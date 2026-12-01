import sys,html,datetime; sys.path.insert(0,'/home/claude')
from t3lib import *
exec(open('/home/claude/t3b.py',encoding='utf-8').read().split("with sync_playwright() as p:")[0].split("from t3lib import *")[1])
def overflow(pg): return pg.evaluate("document.documentElement.scrollWidth>document.documentElement.clientWidth+1")
with sync_playwright() as p:
    br=p.chromium.launch()
    # YL: tạo hồ sơ bé và lọc theo bé
    sql("delete from wp_mm_child_profile where customer_id=2")
    c,pg=new(br); login(pg); go(pg,"/tai-khoan/mm-children/",1200)
    dob=(datetime.date.today()-datetime.timedelta(days=245)).isoformat()
    pg.fill("input[name=child_name]","Bé Na"); pg.fill("input[name=birth_date]",dob); pg.check("input[name=dob_consent]")
    pg.click(".woocommerce-MyAccount-content form button[type=submit], .woocommerce-MyAccount-content form input[type=submit]"); pg.wait_for_load_state("load"); pg.wait_for_timeout(1000)
    t=pg.inner_text(".woocommerce-MyAccount-content"); cid=sql("select child_id from wp_mm_child_profile where customer_id=2 limit 1")
    rec("TC3-33","Tạo hồ sơ bé trong khung tài khoản (YL) rồi thấy trong danh sách",bool(cid) and "Bé Na" in t,f"child_id={cid}; trang: {t[:140]!r}","YL")
    pg.screenshot(path=S+"d-account-children2.png",full_page=True)
    if cid:
        go(pg,f"/cua-hang/?mm_child={cid}",1500); tt=sorted(html.unescape(x) for x in titles(pg)); sel=pg.eval_on_selector("form.mm-age-filter select[name=mm_child]","e=>e.value") if pg.query_selector("form.mm-age-filter select[name=mm_child]") else None
        rec("TC3-34","Lọc theo bé đã tạo (≈8 tháng): ra 3 sản phẩm đúng nhãn, ô chọn bé giữ lựa chọn",len(tt)==3 and sel==cid,f"{len(tt)} sản phẩm; select={sel}; {tt}","AL/YL"); pg.screenshot(path=S+"d-shop-child.png")
    c.close()
    # Điện thoại: cả hành trình
    sql("delete from wp_woocommerce_sessions"); sql("delete from wp_usermeta where meta_key like '%persistent_cart%'")
    c,pg=new(br,True); ovs={}
    for name,path in (("home","/"),("shop-age","/cua-hang/?mm_age=6"),("shop","/cua-hang/")):
        go(pg,path,1500); ovs[name]=overflow(pg); pg.screenshot(path=S+f"m-{name}.png",full_page=(name!="shop"))
    pid=sql("select post_id from wp_postmeta where meta_key='_sku' and meta_value='MM-KU-100'")
    go(pg,"/product/khan-uot-mam-mart-100-to/",1200); ovs["product"]=overflow(pg); pos=pg.evaluate("getComputedStyle(document.querySelector('.single_add_to_cart_button')).position"); pg.screenshot(path=S+"m-product.png")
    pg.click(".single_add_to_cart_button"); pg.wait_for_load_state("load"); rows=cart_rows(pg); ovs["cart"]=overflow(pg); pg.screenshot(path=S+"m-cart.png",full_page=True)
    pg.click("a.wc-block-cart__submit-button"); pg.wait_for_load_state("load"); pg.wait_for_timeout(1500)
    login(pg,"khach_a",pg.url.replace(B,"")); 
    go(pg,"/thanh-toan/",2500); ovs["checkout"]=overflow(pg); pg.screenshot(path=S+"m-checkout.png",full_page=True)
    try:
        fill_ship(pg,"Hồ Chí Minh"); place(pg,"cod"); ovs["thanks"]=overflow(pg); pg.screenshot(path=S+"m-thanks.png",full_page=True); ok=("order-received" in pg.url)
    except Exception as ex: ok=False; print("mobile place err",str(ex)[:150])
    go(pg,"/tai-khoan/orders/",1200); ovs["orders"]=overflow(pg); pg.screenshot(path=S+"m-orders.png",full_page=True)
    rec("TC3-40","Điện thoại 390px: cả hành trình (trang chủ → lọc tuổi → chi tiết → giỏ → đăng nhập → thanh toán → đặt COD → xem đơn) hoàn tất",ok and len(rows)>=1,f"đặt xong={ok}; giỏ {len(rows)} dòng","AL")
    rec("TC3-41","Điện thoại: không trang nào tràn ngang",not any(ovs.values()),f"tràn ngang: {ovs}","AL","m-checkout")
    rec("TC3-42","Điện thoại: nút Thêm vào giỏ cố định ở đáy trang chi tiết",pos=="fixed",f"position={pos}","AL","m-product")
    c.close(); save(); br.close()
