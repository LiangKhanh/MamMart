import json, re, subprocess, os
from playwright.sync_api import sync_playwright
B="http://127.0.0.1:8080"; S="/home/claude/s3/"
R=[]
def sql(q):
    return subprocess.run(["mysql","-uroot","mammart_db","-N","-e",q],capture_output=True,text=True).stdout.strip()
def rec(id,name,ok,obs,owner="",shot=None):
    R.append(dict(id=id,name=name,ok=ok,obs=obs,owner=owner,shot=shot)); print(("PASS " if ok else "FAIL ")+id,"|",obs[:260].replace("\n"," "),flush=True)
def new(br,mobile=False):
    c=br.new_context(viewport={"width":390,"height":844} if mobile else {"width":1366,"height":900},is_mobile=mobile)
    p=c.new_page(); p.set_default_timeout(25000); return c,p
def go(pg,path,wait=800):
    pg.goto(B+path,wait_until="load"); pg.wait_for_timeout(wait)
def login(pg,u="khach_a",nxt="/tai-khoan/"):
    go(pg,nxt,300)
    if pg.query_selector("#username"):
        pg.fill("#username",u); pg.fill("#password",os.environ.get("MM_TEST_PASS","")); pg.click("button[name=login]"); pg.wait_for_load_state("load"); pg.wait_for_timeout(800)
def titles(pg):
    return [e.inner_text().strip() for e in pg.query_selector_all(".wc-block-product .wp-block-post-title, .wc-block-product h2, .wc-block-product h3")]
def add_url(pg,pid,qty=1):
    go(pg,f"/?add-to-cart={pid}&quantity={qty}",300)
def cart_rows(pg):
    go(pg,"/gio-hang/",1800)
    return pg.eval_on_selector_all(".wc-block-cart-items__row","els=>els.map(e=>({n:((e.querySelector('.wc-block-components-product-name')||{}).innerText||''),q:(e.querySelector('input.wc-block-components-quantity-selector__input')||{}).value}))")
def save():
    import os
    old=json.load(open("/home/claude/results3.json",encoding="utf-8")) if os.path.exists("/home/claude/results3.json") else []
    m={r["id"]:r for r in old}
    for r in R: m[r["id"]]=r
    json.dump(sorted(m.values(),key=lambda r:r["id"]),open("/home/claude/results3.json","w"),ensure_ascii=False,indent=1)
