import sys,re,subprocess; sys.path.insert(0,'/home/claude')
from t3lib import *
with sync_playwright() as p:
    br=p.chromium.launch(); c,pg=new(br)
    # TC3-50: liên kết trong thư mục con /mammart/
    bad=[]; seen=set(); roots=["/","/cua-hang/","/gio-hang/","/tai-khoan/"]
    for r in roots:
        go(pg,r,1200)
        for h in pg.eval_on_selector_all("a[href]","els=>els.map(e=>e.href)"):
            h=h.split('#')[0]
            if h.startswith(B) and h not in seen and not re.search(r"(logout|add-to-cart|\.(css|js|jpg|png|webp))",h):
                seen.add(h); st=pg.request.get(h).status
                if st>=400: bad.append((st,h.replace(B,"")))
    rec("TC3-50","Site nằm ở thư mục con /mammart/: mọi liên kết nội bộ ở trang chủ/cửa hàng/giỏ/tài khoản mở được (không 404)",not bad,f"đã thử {len(seen)} liên kết; lỗi: {bad[:5]}","AL")
    # TC3-51: ảnh không trỏ tới file thiếu
    go(pg,"/",1500); go(pg,"/cua-hang/",1500)
    imgs=pg.eval_on_selector_all("img","els=>els.map(e=>e.currentSrc||e.src)")
    miss=[]; 
    for s in set(imgs):
        if s.startswith(B) and "/wp-content/" in s:
            if pg.request.get(s).status>=400: miss.append(s[-70:])
    remote=[s for s in imgs if "concung" in s]
    rec("TC3-51","Ảnh sản phẩm: không còn ảnh trỏ vào file thiếu trong uploads; ảnh thiếu file dùng link gốc/ảnh giữ chỗ",not miss,f"{len(imgs)} ảnh trên trang; link gốc: {len(remote)}; file cục bộ thiếu: {miss[:3]}","AL/KH")
    pg.screenshot(path=S+"d-shop-laragon.png")
    # TC3-52: bộ kiểm tra máy
    r=subprocess.run(["php","/tmp/mm2/Docs/T3-AL/kiem_tra_may.php"],capture_output=True,text=True)
    errs=[l for l in r.stdout.splitlines() if "[LỖI]" in l]
    rec("TC3-52","Bộ kiểm tra máy (kiem_tra_may.php) không báo lỗi sau khi chạy setup",not errs,f"{r.stdout.splitlines()[-1] if r.stdout else r.stderr[:100]}; lỗi: {errs}","AL")
    c.close(); save(); br.close()
