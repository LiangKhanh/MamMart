import sys,html; sys.path.insert(0,'/home/claude')
from t3lib import *
exec(open('/home/claude/t3b.py',encoding='utf-8').read().split("with sync_playwright() as p:")[0].split("from t3lib import *")[1])
def reload_results():
    try: return json.load(open("/home/claude/results3.json",encoding="utf-8"))
    except Exception: return []

with sync_playwright() as p:
    br=p.chromium.launch()
    # SePay tỉnh khác
    c,pg=new(br); sql("delete from wp_woocommerce_sessions"); login(pg); add_url(pg,893,1); go(pg,"/thanh-toan/",2500)
    fill_ship(pg,"Đồng Nai",addr="1 Võ Thị Sáu",city="Biên Hòa"); place(pg,"mammart_sepay"); url=pg.url; txt=pg.inner_text("body"); pg.screenshot(path=S+"d-order-sepay.png",full_page=True)
    oid=re.search(r"order-received/(\d+)",url); oid=oid.group(1) if oid else None
    if oid:
        st=sql(f"select status from wp_wc_orders where id={oid}"); tot=sql(f"select total_amount from wp_wc_orders where id={oid}")
        rec("TC3-24","Đặt SePay (mô phỏng) tỉnh khác: phí 30.000, đơn 'Chờ thanh toán', hướng dẫn chuyển khoản hiện ở trang thành công",(st in("wc-on-hold","wc-pending")) and bool(re.search(r"(Shipping|Phí giao):\s*30\.000",txt.replace("\xa0"," "))) and (float(tot)-30000)%155000==0,f"trạng thái={st}; tổng={tot}; trang: {txt[txt.find('Thanh toán'):][:200]!r}","NL")
    else: rec("TC3-24","Đặt SePay (mô phỏng) tỉnh khác",False,f"không sang trang thành công: {url}; {pg.inner_text('body')[:200]!r}","NL")
    c.close()
    # hết tồn ở bước thanh toán
    c,pg=new(br); login(pg); sql("delete from wp_woocommerce_sessions"); pid=sql("select ID from wp_posts p join wp_postmeta m on m.post_id=p.ID and m.meta_key='_sku' and m.meta_value='MM-SS-NB' limit 1")
    sql(f"update wp_postmeta set meta_value='1' where post_id={pid} and meta_key='_stock'; update wp_postmeta set meta_value='instock' where post_id={pid} and meta_key='_stock_status'")
    add_url(pg,pid,1); go(pg,"/thanh-toan/",2500); 
    sql(f"update wp_postmeta set meta_value='0' where post_id={pid} and meta_key='_stock'; update wp_postmeta set meta_value='outofstock' where post_id={pid} and meta_key='_stock_status'")
    fill_ship(pg,"Hồ Chí Minh"); place(pg,"cod"); txt=pg.inner_text("body"); n=sql("select count(*) from wp_wc_orders where status like 'wc-%' and total_amount=170000")
    pg.screenshot(path=S+"d-checkout-oos.png",full_page=True)
    rec("TC3-25","Hết hàng ngay lúc đặt (người khác mua trước): không tạo đơn, báo rõ cho khách",("order-received" not in pg.url) and bool(re.search("hết hàng|không đủ|còn lại|out of stock",txt,re.I)),f"URL={pg.url}; thông báo: {[l for l in txt.split(chr(10)) if re.search('hết hàng|không đủ|Sorry|stock|còn',l,re.I)][:3]}","NL/AL")
    sql(f"update wp_postmeta set meta_value='5' where post_id={pid} and meta_key='_stock'; update wp_postmeta set meta_value='instock' where post_id={pid} and meta_key='_stock_status'")
    c.close()
    # Tài khoản + YL
    c,pg=new(br); login(pg); go(pg,"/tai-khoan/",1200); items=[e.inner_text().strip() for e in pg.query_selector_all(".woocommerce-MyAccount-navigation li")]
    rec("TC3-30","Khung tài khoản sau ghép: giữ mục của LI/YL, không còn mục giả 'mm-baby'",("Hồ sơ bé" in " ".join(items) or "Hồ sơ của bé" in " ".join(items)) and "Đơn hàng của tôi" in items,f"menu: {items}","AL")
    pg.screenshot(path=S+"d-account.png",full_page=True)
    hrefs=pg.eval_on_selector_all(".woocommerce-MyAccount-navigation li a","els=>els.map(e=>e.getAttribute('href'))")
    yl=[h for h in hrefs if 'mm-children' in h]
    if yl:
        go(pg,"/tai-khoan/mm-children/",1500); pg.screenshot(path=S+"d-account-children.png",full_page=True); t=pg.inner_text(".woocommerce-MyAccount-content")
        rec("TC3-31","Mở 'Hồ sơ bé' (YL) trong khung tài khoản của AL",len(t)>20,t[:200],"YL/AL")
        # tạo hồ sơ bé qua giao diện
        inputs=[(e.get_attribute("name"),e.get_attribute("type")) for e in pg.query_selector_all(".woocommerce-MyAccount-content input, .woocommerce-MyAccount-content select")]
        print("form fields:",inputs)
    else: rec("TC3-31","Mở 'Hồ sơ bé' (YL)",False,f"không thấy liên kết mm-children: {hrefs}","AL/YL")
    for ep,own in (("mm-plans","LO"),("mm-offers","PH")):
        go(pg,f"/tai-khoan/{ep}/",1000); t=pg.inner_text(".woocommerce-MyAccount-content")
        rec(f"TC3-32-{ep}",f"Mục {ep}: hiện ghi chú rõ chưa có bản thật ({own})",own.replace('L','L') and ("do T2-" in t),t[:140],"AL")
    c.close(); save(); br.close()
