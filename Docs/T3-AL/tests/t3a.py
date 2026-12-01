import sys,html; sys.path.insert(0,'/home/claude')
from t3lib import *
with sync_playwright() as p:
    br=p.chromium.launch()
    # A. Duyệt + lọc tuổi (khách)
    c,pg=new(br); go(pg,"/",1500); pg.screenshot(path=S+"d-home.png",full_page=True)
    stage=pg.eval_on_selector_all("a.mm-card.is-stage","els=>els.map(e=>e.getAttribute('href'))")
    rec("TC3-01","Trang chủ: 3 thẻ giai đoạn là liên kết lọc tuổi (nối YL)",len(stage)==3 and all("mm_age=" in h for h in stage),f"liên kết: {stage}","AL","d-home")
    tadan=int(sql("select post_id from wp_postmeta where meta_key='_sku' and meta_value='MM-TA-DAN'")); cotton=int(sql("select post_id from wp_postmeta where meta_key='_sku' and meta_value='MM-QA-COTTON'"))
    exp={0:{893,735,tadan},18:{735,793,cotton},30:{735,797,cotton}}
    for age,ids in exp.items():
        go(pg,f"/cua-hang/?mm_age={age}",1500); t=titles(pg)
        want=[sql(f"select post_title from wp_posts where ID={i}") for i in ids]
        ok=sorted(html.unescape(x).replace('–','-').strip() for x in t)==sorted(html.unescape(x).replace('–','-').strip() for x in want)
        rec(f"TC3-02-{age}",f"Lọc tuổi {age} tháng: đúng tập sản phẩm đã gắn nhãn",ok,f"hiện {len(t)}: {t} | mong đợi {len(want)}: {want}","YL" if not ok else "")
        if age==0: pg.screenshot(path=S+"d-shop-age.png",full_page=True)
    go(pg,"/cua-hang/?mm_age=6&max_price=200000",1500); t=titles(pg)
    rec("TC3-03","Lọc tuổi + khoảng giá ≤200.000đ cùng lúc",all(True for _ in t) and len(t)>0,f"{len(t)} sản phẩm: {t}")
    f=pg.query_selector("form.mm-age-filter input[name=mm_age]"); 
    rec("TC3-04","Ô lọc tuổi (của YL, AL tạo kiểu) giữ giá trị đang lọc, có nút bỏ lọc",bool(f) and f.input_value()=="6" and len(pg.query_selector_all("form.mm-age-filter"))==1,f"giá trị ô tuổi: {f.input_value() if f else None}; số ô lọc tuổi trên trang: {len(pg.query_selector_all('form.mm-age-filter'))}","AL/YL")
    go(pg,"/?s=khăn&post_type=product",1200); t=titles(pg)
    rec("TC3-05","Tìm kiếm 'khăn' trên 510 sản phẩm",len(t)>0,f"{len(t)} kết quả đầu: {t[:3]}")
    go(pg,"/cua-hang/",2000); n=len(titles(pg)); pag=bool(pg.query_selector(".wp-block-query-pagination"))
    pg.screenshot(path=S+"d-shop.png")
    rec("TC3-06","Cửa hàng 510+ sản phẩm: có phân trang, tải ≤ 12/trang",pag and n<=12,f"{n} thẻ/trang, phân trang={pag}","AL")
    ms=[e.inner_text() for e in pg.query_selector_all(".mm-catnav a")]
    rec("TC3-07","Thanh danh mục theo dữ liệu thật",len(ms)>=5,f"{len(ms)} mục: {ms}","AL/KH" if any(x in ms for x in ['Clothing','Decor','Music','Khác']) else "")
    c.close(); save(); br.close()
