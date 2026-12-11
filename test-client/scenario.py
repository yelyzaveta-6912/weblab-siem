#!/usr/bin/env python3
import argparse, urllib.request, urllib.parse, urllib.error, http.cookiejar, time
p=argparse.ArgumentParser();p.add_argument('scenario',choices=['normal','waf','login','access','incident']);p.add_argument('--count',type=int,default=5);p.add_argument('--interval',type=float,default=1);a=p.parse_args()
if not 1<=a.count<=10 or not 0<=a.interval<=30:p.error('bounded lab traffic only')
client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()),urllib.request.ProxyHandler({}))
def req(path,data=None,expected=200):
 try:
  with client.open(urllib.request.Request('http://web-server'+path,data=urllib.parse.urlencode(data).encode() if data else None),timeout=5) as r: code=r.status
 except urllib.error.HTTPError as e:code=e.code
 print(path.split('?')[0],code,flush=True)
 if code!=expected:raise SystemExit(f'Expected {expected}, got {code}')
def login(ok=False):req('/api/login',{'username':'alice','password':'LabAlice2026!' if ok else 'incorrect-lab-password'},200 if ok else 401)
def waf():
 # Fixed harmless signature probes against the isolated lab only.
 for q in ["' OR '1'='1",'<script>alert(1)</script>','../../etc/passwd']:
  req('/search?'+urllib.parse.urlencode({'q':q}),expected=403)
def normal():req('/');req('/search?q=office')
def failures(n):
 for i in range(n):
  login()
  if i+1<n:time.sleep(a.interval)
if a.scenario=='normal':normal()
elif a.scenario=='waf':waf()
elif a.scenario=='login':failures(a.count)
elif a.scenario=='access':login(True);req('/api/documents/101');req('/api/documents/102',expected=403);req('/api/documents/999',expected=404)
else:normal();waf();failures(5);login(True);req('/api/documents/102',expected=403)
