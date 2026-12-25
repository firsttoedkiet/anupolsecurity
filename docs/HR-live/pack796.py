import fitz, re,json, pathlib,zipfile
from pathlib import Path
root=Path('docs'); out=root/'HR-live';out.mkdir(exist_ok=True)
src=root/'HR-live'
txt=(root/'HR-acceptance-25.md').read_text(encoding='utf8')
cases=[]
for chunk in txt.split('### TC-')[1:]:
 lines=[s.strip() for s in chunk.splitlines() if s.strip()]
 cases.append((lines[0],lines[1],lines[2].split('**')[-1],lines[3].split('**')[-1].replace('`',''),lines[4].split('**')[-1]))
assert len(cases)==25
groups=['เปิดอัตราและรับสมัคร','เอกสารและทดลองงาน','วันลาและการจัดเวร','เวลาและเงินเดือน','วินัยและการพ้นสภาพ']
navy='#14324b'; teal='#00796d'; pale='#eaf6f4';amber='#975100'
def rgb(s):return tuple(i/255 for i in bytes.fromhex(s[1:]))
def rect(x,y,w,h,c):p.draw_rect((x,y,x+w,y+h),fill=rgb(c),color=None)
def box(x,y,w,h,body,size=12,c=navy,bold=False):
 css="""@font-face{font-family:t;src:url(tahoma.ttf)}@font-face{font-family:t;font-weight:bold;src:url(tahomabd.ttf)}*{margin:0;padding:0}body{font-family:t;line-height:1.44;font-size:%spt;color:%s;font-weight:%s}"""%(size,c,'bold' if bold else 'normal')
 a,b=p.insert_htmlbox((x,y,x+w,y+h),body,css=css,archive=archive)
 if b<.79:print('scale',tag,len(d),round(b,2),body[:15])
def new(label,title):
 global p
 p=d.new_page(width=595,height=842)
 rect(0,0,595,6,teal);box(32,23,340,21,'ANUPOL SECURITY    /    HUMAN RESOURCES',10,teal,True)
 box(432,23,133,20,tag,10,navy,True)
 box(32,56,526,44,title,22,navy,True);box(32,100,530,30,label,11,teal,True)
 rect(32,794,531,1,'#d4dfe4');box(32,806,486,20,'HR   /   DEV   /   HR  5a80da5      •      25 ธันวาคม 2569      •      เอกสารสำหรับทดสอบ',9)
 box(514,804,46,24,'%02d'%len(d),12,teal,True)
def shot(pic,y,cap):
 f=src/(pic+'.png')
 rect(31,y-1,533,335,'#d1e0e4');p.insert_image((32,y,563,y+333),filename=str(f))
 box(32,y+340,530,28,'ภาพจากระบบจำลอง  •  '+cap,10,teal)
def call(y,title,text,h=89):
 rect(32,y,531,h,pale);rect(32,y,3,h,teal);box(45,y+10,505,22,title,12,teal,True);box(45,y+34,502,h-38,text,11)
def save(name):
 for i,page in enumerate(d):
  assert page.get_text().strip()
  page.get_pixmap(matrix=fitz.Matrix(.15,.15))
 d.save(out/name,garbage=4,deflate=True)
 print(name,len(d),sum(len(pg.get_images()) for pg in d))
 d.close()
archive=fitz.Archive('C:/Windows/Fonts')

d=fitz.open();tag='HR   /   DEV E2E'

import zipfile
old=root/'HR-UAT-167b5ed'
out=root/'HR-UAT-4031a8b';out.mkdir(exist_ok=True)
dev=fitz.open(src/'HR-Dev-Retest-25.pdf')
live=fitz.open(src/'HR-E2E-796.pdf')
for code,title,sub,steps in [
('02','รายงานผลทดสอบและเกณฑ์ตรวจรับ HR','ผลบน Dev และฐานจำลองแยกตามแหล่งหลักฐาน',[
('หน้า 2–12   •   ผลตรวจ Dev ทั้ง 25 กรณี','อ่านผลและข้อจำกัดรายกรณีร่วมกับหลักฐานล่าสุดหน้า 13–15 โดยเฉพาะ TC-13 ซึ่งทดสอบเพิ่มด้วยใบลาเต็มวัน #796'),
('หน้า 13–15   •   ผลล่าสุดของสาย รปภ.','ใบลา #796 ผ่านครบสามขั้น ผู้ยื่นเห็น Approved ส่วนสายออฟฟิศ #790 เคยผ่าน แต่รอบทดสอบซ้ำเปิดแบบฟอร์มไม่สำเร็จ จึงยังไม่ยืนยันซ้ำ'),
('หน้า 16–30   •   ชุดตรวจรับและแบบลงนาม','เอกสารเดิมอ้างอิง 167b5ed ผลอัตโนมัติ 30 กรณี 393 จุดตรวจเป็นผลฐานจำลอง ใช้ผล Dev หน้า 2–15 ประกอบการตัดสินก่อนลงนาม')]),
('03','คู่มือใช้งานระบบฝ่ายบุคคล','เริ่มจากหน้าที่ของคุณ • บทที่ 1–12 อยู่หน้า 2–13',[
('รปภ.   •   ยื่นใบลาและตรวจผล','เปิด /leave เลือกสร้างใบลา ระบุประเภท หน่วย วันเริ่มและวันสิ้นสุด กรอกเหตุผล แล้วบันทึก ตรวจว่ารายการแสดงในตาราง ดูตัวอย่างหน้า 14'),
('ผู้อนุมัติ   •   ตรวจรายการของตน','เปิด /hr ดูใบลารอคุณตรวจสอบ เทียบเลขใบลา วันที่ และเหตุผลก่อนกดอนุมัติขั้นนี้ หากปฏิเสธให้ระบุเหตุผล ดูตัวอย่างหน้า 15'),
('HR   •   เมื่อไม่พบรายการ','ตรวจสายอนุมัติในบทที่ 7 และขั้นที่ดำเนินการล่าสุด หากระบบแจ้งข้อผิดพลาดหลังบันทึก ให้ตรวจตารางใบลาก่อนยื่นซ้ำเพื่อป้องกันรายการซ้ำ')]),
('06','คู่มือการไหลของงานฝ่ายบุคคล','11 กระบวนงานในหน้า 2–12 • ตัวอย่างการส่งต่อจริงหน้า 13–15',[
('สาย รปภ.   •   ผู้ยื่น → สายตรวจ → OP → HR','ตัวอย่าง #796 สายตรวจอนุมัติ 12:46:12 น. OP อนุมัติ 12:46:23 น. และ HR อนุมัติ 12:46:35 น. ผู้ยื่นเปิดรายการเดิมและเห็น Approved'),
('สายออฟฟิศ   •   ผู้ยื่น → หัวหน้าแผนก → HR → CEO','ใบลา #790 เคยผ่านครบสามขั้น รอบสาธิตล่าสุดช่องประเภทลาไม่ปรากฏภายใน 15 วินาที จึงหยุดก่อนส่งและยังไม่ได้ตรวจซ้ำจนจบ'),
('กรณีปฏิเสธ   •   หยุดการส่งต่อ','สายตรวจปฏิเสธใบลา #789 พร้อมเหตุผล สถานะเป็น Reject ตรวจแยกว่ายอดสิทธิ์กลับคืนถูกต้องก่อนรับรองผล')])]:
 d=fitz.open();tag=code+'   /   HR     DEV'
 new(sub,title)
 for i,(a,b) in enumerate(steps):call(143+i*142,a,b,124)
 box(32,585,530,32,'หลักฐานจากบัญชีผู้ยื่น   •   ใบลา #796',13,teal,True)
 p.insert_image((32,625,563,686),filename=str(src/'live076-final.png'))
 box(32,712,530,70,'ภาพจาก Dev ใช้ข้อมูลทดสอบ ส่วนบทเดิมที่ระบุ 167b5ed ใช้เป็นเอกสารอ้างอิงและคงเลขหน้าเดิมไว้ ผลการอนุมัติในระบบยังไม่ยืนยันการส่ง LINE หรือการผ่านครบ 25 กรณี',10.5)
 f=next(old.glob(code+'*.pdf'));base=fitz.open(f)
 if code=='02':d.insert_pdf(dev);d.insert_pdf(live)
 d.insert_pdf(base)
 if code!='02':d.insert_pdf(live,from_page=1 if code=='03' else 0)
 d.set_toc([[1,'ภาพรวม',1],[1,'ผลบน Dev' if code=='02' else 'บทปฏิบัติงาน',2],[1,'หลักฐาน #796',14 if code=='03' else 13]]+([[1,'เกณฑ์และแบบลงนาม',16]] if code=='02' else []))
 save(f.name)
with zipfile.ZipFile(out/'HR-UAT-Dev.zip','w',zipfile.ZIP_DEFLATED) as z:
 for f in out.glob('*.pdf'):
  v=fitz.open(f)
  for pg in v: assert pg.get_pixmap(matrix=fitz.Matrix(.2,.2)).width>0
  z.write(f,f.name)

