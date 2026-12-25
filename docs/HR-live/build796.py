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
 rect(32,794,531,1,'#d4dfe4');box(32,806,486,20,'HR   /   DEV    /    QA14-DEMO-076      •      25 ธันวาคม 2569      •      เอกสารสำหรับทดสอบ',9)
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

def pic(k,y,h):
 p.insert_image((32,y,563,y+h),filename=str(src/('live076-'+k+'.png')))
new('ระบบ Dev   •   25 ธันวาคม 2569   •   เวลาประเทศไทย','ผลทดสอบ E2E การลาของ รปภ. #796')
call(140,'ผ่าน  •  ผู้ยื่นเห็นสถานะ Approved','รปภ. ยื่นลากิจ 1 วัน วันที่ 11 กุมภาพันธ์ 2570 ด้วยรหัส QA14-DEMO-076 ผู้อนุมัติทั้งสามคนดำเนินการตามลำดับ และประวัติปรากฏในบัญชีผู้ยื่น',98)
for i,row in enumerate([('ขั้นอนุมัติ','บัญชีผู้อนุมัติ','เวลาที่บันทึก'),('01   สายตรวจ','#1336','12:46:12'),('02   ฝ่ายปฏิบัติการ (OP)','#1335','12:46:23'),('03   ฝ่ายบุคคล (HR)','#1340','12:46:35')]):
 y=263+i*35
 rect(32,y,531,35,navy if not i else ['#ffffff',pale][i%2])
 for x,t in zip([44,293,434],row):box(x,y+7,220 if x==44 else 125,24,t,11,'#ffffff' if not i else navy,True)
box(32,425,530,24,'หลักฐานจากบัญชี รปภ. หลังอนุมัติ',13,teal,True)
pic('final',460,60)
box(32,544,530,75,'เกณฑ์ผ่าน  ใบลาเลขเดียวกันต้องส่งถึงสายตรวจ จากนั้นถึง OP และ HR ตามลำดับ เมื่อกลับไปเปิดหน้าใบลาของผู้ยื่น ต้องพบวันที่ลา จำนวนวัน ประวัติผู้อนุมัติครบสามคน และสถานะ Approved',11)
call(640,'ขอบเขตผลตรวจรับ','ผลนี้ครอบคลุมเฉพาะกรณีอนุมัติใบลา รปภ. ไม่ยืนยันผลครบ 25 กรณี การส่ง LINE หรือยอดวันลาคงเหลือ ส่วนการทดสอบพนักงานออฟฟิศรอบนี้หยุดก่อนยื่น เนื่องจากช่องประเภทลาไม่ปรากฏภายใน 15 วินาที',125)
new('บัญชีทดสอบ รปภ.   •   เมนูใบลา   •   QA14-DEMO-076','01   ยื่นคำขอลากิจ')
for y,k,t in [(134,'create','เลือกประเภทลากิจ กำหนดวันเริ่มและสิ้นสุดเป็น 11 กุมภาพันธ์ 2570 แล้วกรอกเหตุผล'),(461,'pending','หลังบันทึก ตรวจว่ารายการที่ยื่นปรากฏในหน้าใบลาของ รปภ.')]:
 box(32,y,530,24,t,10.6,navy,True)
 pic(k,y+26,290)
new('ภาพกล่องงานก่อนกดอนุมัติแต่ละขั้น และหน้าผลลัพธ์หลังกลับเข้าบัญชีผู้ยื่น','02   ตรวจสอบเส้นทางอนุมัติ #796')
for i,(k,t) in enumerate([('patrol','สายตรวจ'),('op','ฝ่ายปฏิบัติการ (OP)'),('hr','ฝ่ายบุคคล (HR)')]):
 y=133+i*94
 box(32,y,530,24,str(i+1)+'   '+t+'   •   ตรวจเลขใบลาและกดอนุมัติขั้นนี้',11,teal,True)
 pic(k,y+25,55)
box(32,420,530,25,'4   รปภ. เปิดหน้าใบลาอีกครั้งเพื่อตรวจประวัติและสถานะ Approved',11,teal,True)
pic('screen',448,330)
save('HR-E2E-796.pdf')
v=fitz.open(out/'HR-E2E-796.pdf')
from PIL import Image
sheet=Image.new('RGB',(900,425),'white')
for i,page in enumerate(v):
 pix=page.get_pixmap(matrix=fitz.Matrix(.5,.5));sheet.paste(Image.frombytes('RGB',(pix.width,pix.height),pix.samples),(300*i,0))
sheet.save(out/'preview796.png')

