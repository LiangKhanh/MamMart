import sys,html; sys.path.insert(0,'/home/claude')
from t3lib import *
def fill_ship(pg,state_label,addr="12 Nguyễn Huệ",city="Quận 1",first="Linh",last="Phạm",phone="0901234567"):
    pg.wait_for_timeout(1500)
    if not (pg.query_selector("#shipping-first_name") and pg.query_selector("#shipping-first_name").is_visible()):
        e=pg.query_selector(".wc-block-components-address-card__edit")
        if e: e.click(); pg.wait_for_timeout(800)
    pg.wait_for_selector("#shipping-first_name",state="visible")
    pg.fill("#shipping-first_name",first); pg.fill("#shipping-last_name",last); pg.fill("#shipping-address_1",addr); pg.fill("#shipping-city",city)
    try: pg.fill("#shipping-phone",phone)
    except Exception: pass
    pg.select_option("#shipping-state",label=state_label)
    for _ in range(14):
        pg.wait_for_timeout(1000)
        e=pg.query_selector(".wp-block-woocommerce-checkout-order-summary-block")
        if e and re.search(r"Phí giao hàng\s*\n?\s*[\d\.]+",e.inner_text().replace("\xa0"," ")): break
def summary(pg):
    e=pg.query_selector(".wp-block-woocommerce-checkout-order-summary-block"); return e.inner_text().replace("\n"," | ") if e else ""
def place(pg,method):
    sel=f"input[id*='payment-method-options-{method}']"
    pg.check(sel); pg.wait_for_timeout(800)
    pg.click("button.wc-block-components-checkout-place-order-button"); 
    try: pg.wait_for_url("**/order-received/**",timeout=30000)
    except Exception: pass
    pg.wait_for_timeout(1500)
with sync_playwright() as p:
    br=p.chromium.launch()
    sql("delete from wp_usermeta where meta_key like '%persistent_cart%'"); sql("delete from wp_woocommerce_sessions")
    c,pg=new(br); login(pg)  # khach_a
    # khách mua: giỏ -> thanh toán COD HCM
    add_url(pg,893,2); rows=cart_rows(pg); pg.screenshot(path=S+"d-cart-real.png",full_page=True)
    pg.wait_for_selector(".wc-block-components-product-name"); rows=cart_rows(pg); pg.wait_for_selector(".wc-block-components-product-name"); rows=pg.eval_on_selector_all(".wc-block-cart-items__row","els=>els.map(e=>({n:((e.querySelector('.wc-block-components-product-name')||{}).innerText||''),q:(e.querySelector('input.wc-block-components-quantity-selector__input')||{}).value}))")
    q=int(rows[0]['q']) if rows and rows[0]['q'] else 0; base=155000*q; fmt=lambda n: f"{n:,}".replace(",",".")
    rec("TC3-10","Thêm SP thật (510) vào giỏ, hiện đủ tên/giá/thương hiệu",len(rows)==1 and rows[0]['q']=="2",f"{rows}","AL","d-cart-real")
    pg.wait_for_timeout(1500)
    stock0=int(sql("select meta_value from wp_postmeta where post_id=893 and meta_key='_stock'"))
    pg.click("a.wc-block-cart__submit-button"); pg.wait_for_load_state("load"); pg.wait_for_timeout(2500)
    rec("TC3-11","Từ giỏ bấm thanh toán (đã đăng nhập) → trang thanh toán",("thanh-toan" in pg.url),pg.url,"AL")
    pays=[e.inner_text().split("\n")[0] for e in pg.query_selector_all(".wc-block-components-radio-control__option") ]
    rec("TC3-12","Trang thanh toán: có COD và SePay, nhãn tiếng Việt",any("COD" in x for x in pays) and any("SePay" in x for x in pays),f"{pays}","NL/AL")
    pg.screenshot(path=S+"d-checkout-before.png",full_page=True)
    en=[w for w in ["Contact information","Shipping address","Place Order","Payment options","Shipping options"] if w in pg.inner_text("body")]
    rec("TC3-13","Trang thanh toán còn chuỗi tiếng Anh chính?",len(en)==0,f"còn tiếng Anh: {en}","AL")
    fill_ship(pg,"Hồ Chí Minh"); s=summary(pg)
    s=s.replace("\xa0"," ")
    rec("TC3-14","Chọn Hồ Chí Minh: phí giao 20.000đ, tổng = hàng + 20.000",("20.000" in s and fmt(base+20000) in s),f"hàng {fmt(base)}; kỳ vọng tổng {fmt(base+20000)}; thực tế: "+s[-150:],"NL")
    pg.screenshot(path=S+"d-checkout-hcm.png",full_page=True)
    pg.select_option("#shipping-state",label="Hà Nội")
    for _ in range(12):
        pg.wait_for_timeout(1000); s2=summary(pg).replace("\xa0"," ")
        if re.search(r"Phí giao hàng \| 30\.000",s2): break
    rec("TC3-15","Đổi sang Hà Nội: phí giao 30.000đ, tổng = hàng + 30.000",(bool(re.search(r"Phí giao hàng \| 30\.000",s2)) and fmt(base+30000) in s2),f"kỳ vọng tổng {fmt(base+30000)}; thực tế: "+s2[-150:],"NL")
    pg.select_option("#shipping-state",label="Hồ Chí Minh"); pg.wait_for_timeout(2500)
    place(pg,"cod"); url=pg.url; txt=pg.inner_text("body")
    pg.screenshot(path=S+"d-order-received.png",full_page=True)
    oid=re.search(r"order-received/(\d+)",url); oid=oid.group(1) if oid else None
    rec("TC3-16","Đặt COD tại TP.HCM: sang trang đặt hàng thành công",bool(oid),url,"NL")
    if oid:
        st=sql(f"select status from wp_wc_orders where id={oid}") or sql(f"select post_status from wp_posts where ID={oid}")
        tot=sql(f"select total_amount from wp_wc_orders where id={oid}") or sql(f"select meta_value from wp_postmeta where post_id={oid} and meta_key='_order_total'")
        stock1=int(sql("select meta_value from wp_postmeta where post_id=893 and meta_key='_stock'"))
        rec("TC3-17","Đơn COD: trạng thái 'Chờ xác nhận', tổng = hàng + 20.000, CHƯA trừ tồn (trừ khi admin duyệt)",("cod-awaiting" in st) and tot.startswith(str(base+20000)) and stock1==stock0,f"trạng thái={st}; tổng={tot}; tồn {stock0}→{stock1}","NL")
        left=[w for w in ["Order received","Thank you","Order #","Payment:","November","Payment method"] if w in txt]
        rec("TC3-18","Trang đặt hàng thành công: nhãn tiếng Việt",len(left)==0,f"còn tiếng Anh: {left}; đoạn: {txt[txt.find('Đặt hàng') if 'Đặt hàng' in txt else 0:][:160]!r}","AL")
    rows=cart_rows(pg); rec("TC3-19","Sau khi đặt: giỏ trống",len(rows)==0,f"{len(rows)} dòng","NL/AL")
    # xem đơn trong tài khoản (LI)
    go(pg,"/tai-khoan/orders/",1500); pg.screenshot(path=S+"d-account-orders.png",full_page=True); t=pg.inner_text(".woocommerce-MyAccount-content")
    rec("TC3-20","Tài khoản → Đơn hàng của tôi: đơn vừa đặt có trong danh sách (LI), cột trạng thái tiếng Việt",bool(oid) and (f"#{oid}" in t or str(oid) in t),t[:230],"LI")
    if oid:
        go(pg,f"/tai-khoan/view-order/{oid}/",1500); pg.screenshot(path=S+"d-order-view.png",full_page=True); tv=pg.inner_text(".woocommerce-MyAccount-content")
        rec("TC3-21","Xem chi tiết đơn của chính mình",("Khăn" in tv),tv[:260],"LI")
        c2,pg2=new(br); login(pg2,"khach_b"); go(pg2,f"/tai-khoan/view-order/{oid}/",1200); tb=pg2.inner_text("body")
        rec("TC3-22","Khách B mở đơn của khách A: bị từ chối, không lộ chi tiết",("Khăn lau" not in tb),tb[tb.find('Tài khoản'):][:160].replace("\n"," "),"LI"); c2.close()
        # nút hủy của khách (NL)
        go(pg,f"/tai-khoan/view-order/{oid}/",800); cancel=[e.inner_text() for e in pg.query_selector_all("a,button") if re.search("Hủy|hủy|Cancel",e.inner_text() or "")]
        rec("TC3-23","Đơn chưa đóng gói: khách thấy nút hủy đơn (NL)",len(cancel)>0,f"nút: {cancel[:3]}","NL")
    c.close(); save(); br.close()
