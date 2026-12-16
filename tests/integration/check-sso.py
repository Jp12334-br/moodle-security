from pathlib import Path
import ssl
import urllib.request as req, urllib.parse as url, urllib.error as err
import http.cookiejar, re, json, plistlib, hashlib, html, subprocess

fixture=json.loads(Path('.tmp/seb-http-fixture.json').read_text())
cfg=dict(x.split('=',1) for x in Path('.env').read_text().splitlines() if '=' in x and not x.startswith('#'))
base=cfg['MOODLE_URL']; ua='Mozilla/5.0 SEB/3.10.2.920'
def client(save=False):
    jar=http.cookiejar.LWPCookieJar('.tmp/seb-sso-cookies.txt' if save else '.tmp/seb-origin-cookies.txt')
    return req.build_opener(req.HTTPSHandler(context=ssl.create_default_context(cafile='.tls/localhost.crt')),req.HTTPCookieProcessor(jar)),jar
browser,browserjar=client(); seb,sebjar=client(True); admin,_=client()
def request(op,path,data=None,headers=None):
    u=path if path.startswith('http') else base+path
    body=None if data is None else url.urlencode(data).encode()
    return op.open(req.Request(u,data=body,headers=headers or {}),timeout=90)
def denied(op,path,headers=None,data=None):
    try: request(op,path,data,headers); raise AssertionError('Unexpected access')
    except err.HTTPError as e: assert e.code==403, e.code
def login(op,username,password):
    h=request(op,'/login/index.php').read().decode()
    token=re.search(r'name="logintoken" value="([^"]+)"',h).group(1)
    r=request(op,'/login/index.php',{'username':username,'password':password,'logintoken':token})
    h=r.read().decode(); assert 'logout.php' in h
def sesskey(h): return re.search(r'"sesskey"\s*:\s*"([a-zA-Z0-9]+)"',h).group(1)
def helper(action, data):
    raw=data if isinstance(data,bytes) else json.dumps(data).encode()
    result=subprocess.run(['docker','compose','exec','-T','--user','www-data','moodle','php','/tmp/sso-test-helper.php',action],input=raw,capture_output=True,check=True)
    return result.stdout.decode().strip()
login(browser,fixture['username'],fixture['password'])
view='/mod/quiz/view.php?id='+str(fixture['cmid'])
r=request(browser,view); h=r.read().decode()
assert '/local/exam_seb/prepare.php?' in r.url
assert 'questiontext' not in h
r=request(browser,view+'&attempt=999999'); assert '/prepare.php?' in r.url
sk=sesskey(h)
denied(browser,'/mod/quiz/startattempt.php',data={'cmid':fixture['cmid'],'sesskey':sk})
denied(browser,'/mod/quiz/startattempt.php',data={'cmid':fixture['cmid'],'sesskey':sk,'attempt':999999})
plain=request(browser,'/mod/quiz/view.php?id='+str(fixture['plaincmid']))
assert '/prepare.php' not in plain.url and plain.status==200
login(admin,cfg['MOODLE_ADMIN_USER'],cfg['MOODLE_ADMIN_PASSWORD'])
r=request(admin,view); assert '/prepare.php?' in r.url
denied(admin,'/mod/quiz/startattempt.php',data={'cmid':fixture['cmid'],'sesskey':sesskey(r.read().decode()),'forcenew':1})
print('OK: Protected exam denied outside SEB for student and administrator; ordinary quiz remains accessible',flush=True)

# Complete the separate preparation test; it must not authenticate the receiving client.
quick,_=client()
request(quick,fixture['starturl'],headers={'User-Agent':ua,'X-SafeExamBrowser-ConfigKeyHash':fixture['hash']}).close()
assert not json.loads(request(quick,'/local/exam_seb/check_status.php').read())['valid']

def issue():
    prep=request(browser,'/local/exam_seb/prepare.php?cmid='+str(fixture['cmid'])).read().decode()
    launch=html.unescape(re.search(r'href="([^\"]*/local/exam_seb/launch.php[^\"]*)"',prep).group(1))
    h=request(browser,launch).read().decode()
    configurl=html.unescape(re.search(r'href="(sebs?://[^\"]+)"',h).group(1))
    configurl=re.sub(r'^sebs?://',url.urlparse(base).scheme+'://',configurl)
    xml=request(seb,configurl).read()
    props=plistlib.loads(xml)
    assert props['examSessionClearCookiesOnStart'] is True
    assert props['examSessionClearCookiesOnEnd'] is False
    assert props['examSessionReconfigureAllow'] is True
    u=props['startURL']; token=url.parse_qs(url.urlparse(u).query)['token'][0]
    k=helper('key',xml)
    headers={'User-Agent':ua,'X-SafeExamBrowser-ConfigKeyHash':hashlib.sha256((u+k).encode()).hexdigest()}
    return u,token,headers,configurl

u,token,headers,configurl=issue()
denied(seb,u)
denied(seb,u,{'User-Agent':ua})
denied(seb,u,{'User-Agent':ua,'X-SafeExamBrowser-ConfigKeyHash':'0'*64})
wrong=configurl.replace('cmid='+str(fixture['cmid']),'cmid='+str(fixture['plaincmid']))
denied(seb,wrong)
print('OK: Login handoff requires correct quiz, client and Config Key',flush=True)
r=request(seb,u,headers=headers)
native=r.read(); props=plistlib.loads(native)
assert '/mod/quiz/accessrule/seb/config.php' in r.url
assert props['examSessionClearCookiesOnStart'] is False
assert props['examSessionClearCookiesOnEnd'] is True
denied(seb,u,headers)
outsider,_=client(); denied(outsider,u,headers)
r=request(seb,'/my/'); assert '/login/' not in r.url and 'logout.php' in r.read().decode()
r=request(browser,'/my/'); assert '/login/' not in r.url
name='MoodleSessionMoodleSecurity'
assert next(c.value for c in sebjar if c.name==name)!=next(c.value for c in browserjar if c.name==name)
nativekey=helper('key',native)
assert nativekey==fixture['quizkey']
headersquiz={'User-Agent':ua,'X-SafeExamBrowser-ConfigKeyHash':hashlib.sha256((base+view+nativekey).encode()).hexdigest()}
r=request(seb,view,headers=headersquiz); assert r.status==200 and '/prepare.php' not in r.url
r=request(seb,view); assert '/prepare.php' in r.url
sebjar.save(ignore_discard=True,ignore_expires=True)
print('OK: SEB logs in automatically with a distinct rotated session; source browser stays logged in; replay denied',flush=True)
print('OK: Native exam configuration preserves login and exam access still requires SEB headers on each request',flush=True)

u,t,head,_=issue(); helper('expire',{'token':t}); denied(outsider,u,head)
u,t,head,_=issue(); helper('suspend',{'value':1})
try: denied(outsider,u,head)
finally: helper('suspend',{'value':0})
u,t,head,_=issue()
h=request(browser,'/my/').read().decode()
request(browser,'/login/logout.php?sesskey='+sesskey(h)).close()
denied(outsider,u,head)
print('OK: Expired grant, suspended account and logged-out source session cannot authenticate SEB',flush=True)
# Leave a fresh automatically authenticated SEB session for the delivery test.
login(browser,fixture['username'],fixture['password'])
u,t,head,_=issue(); request(seb,u,headers=head).close()
sebjar.save(ignore_discard=True,ignore_expires=True)
page=request(browser,'/my/').read().decode()
browserjar.save(ignore_discard=True,ignore_expires=True)
watch={'token':t,'sesskey':sesskey(page),'courseid':fixture['courseid'],'cmid':fixture['cmid']}
Path('.tmp/seb-watch.json').write_text(json.dumps(watch))
status=json.loads(request(browser,'/local/exam_seb/run_status.php?'+url.urlencode({'token':t,'sesskey':watch['sesskey']})).read())
assert status['state']=='launched' and status['courseurl'].startswith('https://')
Path('.tmp/sso-http-result.json').write_text(json.dumps({'passed':True}))
