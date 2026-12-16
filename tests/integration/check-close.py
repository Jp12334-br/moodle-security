from pathlib import Path
import urllib.request as req, urllib.parse as url, urllib.error as err
import http.cookiejar, ssl, json, re, hashlib, html, subprocess

f=json.loads(Path('.tmp/seb-http-fixture.json').read_text())
cfg=dict(x.split('=',1) for x in Path('.env').read_text().splitlines() if '=' in x and not x.startswith('#'))
base=cfg['MOODLE_URL']; ua='Mozilla/5.0 SEB/3.10.2.920'
context=ssl.create_default_context(cafile='.tls/localhost.crt')
originjar=http.cookiejar.LWPCookieJar('.tmp/seb-origin-cookies.txt');originjar.load(ignore_discard=True,ignore_expires=True)
origin=req.build_opener(req.HTTPSHandler(context=context),req.HTTPCookieProcessor(originjar))
def get(op,path,data=None,headers=None):
    path=path if path.startswith('http') else base+path
    r=op.open(req.Request(path,data=None if data is None else url.urlencode(data).encode(),headers=headers or {}),timeout=90)
    return r.url,r.read().decode()
def key(xml):
    r=subprocess.run(['docker','compose','exec','-T','--user','www-data','moodle','php','/tmp/sso-test-helper.php','key'],input=xml,capture_output=True,check=True)
    return r.stdout.decode().strip()
def inspect(attempt):
    r=subprocess.run(['docker','compose','exec','-T','--user','www-data','moodle','php','/tmp/sso-test-helper.php','inspect'],input=json.dumps({'attempt':attempt}).encode(),capture_output=True,check=True)
    return json.loads(r.stdout)
def start(cmid):
    _,prep=get(origin,'/local/exam_seb/prepare.php?cmid='+str(cmid))
    sk=re.search(r'"sesskey"\s*:\s*"([a-zA-Z0-9]+)"',prep).group(1)
    launch=html.unescape(re.search(r'href="([^\"]*/local/exam_seb/launch.php[^\"]*)"',prep).group(1))
    _,page=get(origin,launch)
    config=html.unescape(re.search(r'href="(sebs?://[^\"]+)"',page).group(1))
    config=re.sub(r'^sebs?://',url.urlparse(base).scheme+'://',config)
    jar=http.cookiejar.CookieJar(); client=req.build_opener(req.HTTPSHandler(context=context),req.HTTPCookieProcessor(jar))
    xml=client.open(config,timeout=90).read()
    import plistlib
    starturl=plistlib.loads(xml)['startURL'];token=url.parse_qs(url.urlparse(starturl).query)['token'][0]
    r=client.open(req.Request(starturl,headers={'User-Agent':ua,'X-SafeExamBrowser-ConfigKeyHash':hashlib.sha256((starturl+key(xml)).encode()).hexdigest()}),timeout=90)
    native=r.read(); nativekey=key(native)
    settings=plistlib.loads(native)
    assert settings['quitURL']==base+'/local/exam_seb/quit.php'
    assert settings['quitURLConfirm'] is False and settings['quitURLRestart'] is False
    class Redirect(req.HTTPRedirectHandler):
        def redirect_request(self, request, fp, code, msg, headers, newurl):
            result=super().redirect_request(request,fp,code,msg,headers,newurl)
            if result:
                result.add_header('User-Agent',ua)
                result.add_header('X-SafeExamBrowser-ConfigKeyHash',hashlib.sha256((newurl+nativekey).encode()).hexdigest())
            return result
    client=req.build_opener(req.HTTPSHandler(context=context),req.HTTPCookieProcessor(jar),Redirect())
    def call(path,data=None):
        full=path if path.startswith('http') else base+path
        return get(client,full,data,{'User-Agent':ua,'X-SafeExamBrowser-ConfigKeyHash':hashlib.sha256((full+nativekey).encode()).hexdigest()})
    _,page=call('/mod/quiz/view.php?id='+str(cmid))
    sesskey=re.search(r'"sesskey"\s*:\s*"([a-zA-Z0-9]+)"',page).group(1)
    attempturl,page=call('/mod/quiz/startattempt.php',{'cmid':cmid,'sesskey':sesskey})
    assert '/attempt.php?' in attempturl,attempturl
    attempt=int(url.parse_qs(url.urlparse(attempturl).query)['attempt'][0])
    lease=re.search(r'"pagelease":"([a-f0-9]{64})"',page).group(1)
    def status():
        _,s=get(origin,'/local/exam_seb/run_status.php?'+url.urlencode({'token':token,'sesskey':sk}))
        return json.loads(s)
    return call,attempturl,attempt,lease,sesskey,status

call,attempturl,attempt,lease,sesskey,status=start(f['closecmid'])
u,h=call(attempturl)
assert '/result.php?' in u and 'submitted' in h.lower()
assert inspect(attempt)['guard']=='finished' and inspect(attempt)['state']=='finished'
u,h=call('/mod/quiz/startattempt.php',{'cmid':f['closecmid'],'sesskey':sesskey})
assert '/attempt.php?' in u, u
nextattempt=int(url.parse_qs(url.urlparse(u).query)['attempt'][0])
assert nextattempt != attempt and inspect(nextattempt)['guard']=='active'
assert status()['state']=='finished' and status()['courseurl'].startswith('https://')
print('OK: Reopening the closed URL is rejected; the interrupted attempt is finished and a new allowed attempt opens',flush=True)

call,attempturl,attempt,oldlease,sesskey,status=start(f['exitcmid'])
_,payload=call('/mod/quiz/accessrule/sebsession/navigate.php',{'attempt':attempt,'sesskey':sesskey,'lease':oldlease,'page':'summary'})
nonce=json.loads(payload)['nonce']
call('/mod/quiz/accessrule/sebsession/exit.php',{'attempt':attempt,'sesskey':sesskey,'lease':oldlease})
summary='/mod/quiz/summary.php?'+url.urlencode({'attempt':attempt,'sebnav':nonce})
u,page=call(summary)
assert '/summary.php?' in u and inspect(attempt)['guard']=='active'
lease=re.search(r'"pagelease":"([a-f0-9]{64})"',page).group(1)
call('/mod/quiz/accessrule/sebsession/exit.php',{'attempt':attempt,'sesskey':sesskey,'lease':lease})
u,h=call(summary)
assert '/result.php?' in u and 'submitted' in h.lower()
assert inspect(attempt)['guard']=='finished' and inspect(attempt)['state']=='finished' and status()['state']=='finished'
print('OK: Legitimate single-use navigation works; old-page beacon is ignored; closing the current page finishes the attempt',flush=True)
