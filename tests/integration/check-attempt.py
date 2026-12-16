from pathlib import Path
import ssl
import urllib.request as req, urllib.parse as url, http.cookiejar, json, re, hashlib, threading, time
from html.parser import HTMLParser
f=json.loads(Path('.tmp/seb-http-fixture.json').read_text())
cfg=dict(x.split('=',1) for x in Path('.env').read_text().splitlines() if '=' in x and not x.startswith('#'))
base=cfg['MOODLE_URL']
def key(u): return hashlib.sha256((u+f['quizkey']).encode()).hexdigest()
class Redirect(req.HTTPRedirectHandler):
    def redirect_request(self, request, fp, code, msg, headers, newurl):
        r=super().redirect_request(request,fp,code,msg,headers,newurl)
        if r:
            r.add_header('X-SafeExamBrowser-ConfigKeyHash',key(newurl))
            r.add_header('User-Agent','Mozilla/5.0 SEB/3.10.2.920')
        return r
jar=http.cookiejar.LWPCookieJar('.tmp/seb-sso-cookies.txt')
jar.load(ignore_discard=True,ignore_expires=True)
op=req.build_opener(req.HTTPSHandler(context=ssl.create_default_context(cafile='.tls/localhost.crt')),req.HTTPCookieProcessor(jar),Redirect())
def request(path, data=None, jsonbody=False):
    u=path if path.startswith('http') else base+path
    headers={'User-Agent':'Mozilla/5.0 SEB/3.10.2.920','X-SafeExamBrowser-ConfigKeyHash':key(u)}
    if data is not None:
        if jsonbody: data=json.dumps(data).encode(); headers['Content-Type']='application/json'
        else: data=url.urlencode(data).encode()
    try: r=op.open(req.Request(u,data=data,headers=headers),timeout=90)
    except Exception as e:
        if hasattr(e,'read'): Path('.tmp/attempt-error.html').write_bytes(e.read())
        raise
    return r.url,r.read().decode()
class Forms(HTMLParser):
    def __init__(self,text):
        super().__init__(); self.forms=[]; self.current=None; self.feed(text)
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='form': self.current={'attrs':a,'fields':{},'inputs':[]}; self.forms.append(self.current)
        if self.current is not None and tag=='input' and a.get('name'):
            self.current['inputs'].append(a)
            if a.get('type')=='hidden': self.current['fields'][a['name']]=a.get('value','')
    def handle_endtag(self,tag):
        if tag=='form': self.current=None

_,h=request('/mod/quiz/view.php?id='+str(f['cmid']))
assert 'data-action="seb-start-exam"' in h and 'Start exam' in h
sesskey=re.search(r'"sesskey"\s*:\s*"([a-zA-Z0-9]+)"',h).group(1)
start='/mod/quiz/startattempt.php'
u,h=request(start,{'cmid':f['cmid'],'sesskey':sesskey})
assert 'id=\'proctoring-preflight\'' in h or 'id="proctoring-preflight"' in h
for check in ('camera', 'ai', 'scene', 'network'):
    assert f'data-check="{check}"' in h or f"data-check='{check}'" in h
forms=Forms(h).forms
preflight=next(form for form in forms if any(i['name']=='proctoring' for i in form['inputs']))
data=preflight['fields']; data.update({'proctoring':'1','documentcapturecomplete':'1','submitbutton':'Start attempt'})
u,h=request(start,data)
assert '/attempt.php?' not in u
assert 'document-capture-step' in h
print('OK: Direct start requires preflight and refuses a forged document-complete flag',flush=True)
png='iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0c8AAAAASUVORK5CYII='
_,ajax=request('/lib/ajax/service.php?sesskey='+sesskey+'&info=quizaccess_proctoring_send_document_capture',[
 {'index':0,'methodname':'quizaccess_proctoring_send_document_capture','args':{
  'courseid':f['courseid'],'cmid':f['cmid'],'attemptid':0,'documentpicture':'data:image/png;base64,'+png}}
],jsonbody=True)
reply=json.loads(ajax)[0]
assert not reply.get('error') and reply['data']['captureid']>0, reply.get('exception')
u,h=request(start,data)
assert '/mod/quiz/attempt.php?' in u, u
attemptid=int(url.parse_qs(url.urlparse(u).query)['attempt'][0])
assert 'quizaccess_proctoring/camera' in h and 'quizaccess_sebsession/heartbeat' in h
print('OK: Document capture permits attempt creation; monitoring and heartbeat scripts are attached',flush=True)
lease=re.search(r'"pagelease":"([a-f0-9]{64})"',h).group(1)
stopped=threading.Event()
def ping():
    while not stopped.wait(5):
        try:
            request('/mod/quiz/accessrule/sebsession/heartbeat.php',{'attempt':attemptid,'sesskey':sesskey,'lease':lease})
        except Exception: pass
worker=threading.Thread(target=ping,daemon=True);worker.start()
try:
    answerform=next(form for form in Forms(h).forms if form['attrs'].get('id')=='responseform')
    answerdata=answerform['fields']; answerdata['sebpage']=lease
    answer=next(i for i in answerform['inputs'] if i.get('type')=='radio' and i.get('value')=='1')
    answerdata[answer['name']]='1'; answerdata['next']='Finish attempt'
    action=answerform['attrs']['action']
    u,h=request(action,answerdata)
    assert '/summary.php?' in u, u
    lease=re.search(r'"pagelease":"([a-f0-9]{64})"',h).group(1)
    import subprocess
    inspection=subprocess.run(['docker','compose','exec','-T','--user','www-data','moodle','php','/tmp/sso-test-helper.php','inspect'],input=json.dumps({'attempt':attemptid}).encode(),capture_output=True,check=True)
    state=json.loads(inspection.stdout)
    assert state['state']=='inprogress' and state['guard']=='active',state
    summary=next(form for form in Forms(h).forms if form['fields'].get('finishattempt')=='1')
    summary['fields']['sebpage']=lease
    u,h=request(summary['attrs']['action'],summary['fields'])
    assert '/local/exam_seb/result.php?' in u, u
    assert 'id="seb-quit"' in h and 'https://' in h
    assert 'submitted' in h.lower()
    print('OK: Answer saved, actual submission confirmed, and SEB quit receipt displayed',flush=True)
    Path('.tmp/attempt-http-result.json').write_text(json.dumps({'attemptid':attemptid,'passed':True}))
finally: stopped.set();worker.join(timeout=10)

watch=json.loads(Path('.tmp/seb-watch.json').read_text())
originjar=http.cookiejar.LWPCookieJar('.tmp/seb-origin-cookies.txt');originjar.load(ignore_discard=True,ignore_expires=True)
origin=req.build_opener(req.HTTPSHandler(context=ssl.create_default_context(cafile='.tls/localhost.crt')),req.HTTPCookieProcessor(originjar))
statusurl=base+'/local/exam_seb/run_status.php?'+url.urlencode({'token':watch['token'],'sesskey':watch['sesskey']})
status=json.loads(origin.open(statusurl,timeout=90).read())
assert status['state']=='finished' and status['courseurl'].startswith('https://')
r=origin.open(status['courseurl'],timeout=90)
assert r.status==200 and '/course/view.php?' in r.url and r.url.startswith('https://')
print('OK: Original browser receives confirmed delivery and returns to the matching course over HTTPS',flush=True)
