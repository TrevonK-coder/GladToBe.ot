import cv2, numpy as np
from PIL import Image
P='/home/user/gladtobe.ot/public/img/'
im=np.array(Image.open(P+'gtb5.webp').convert('RGB'))
x0,y0,x1,y1=380,900,830,1480
c=im[y0:y1,x0:x1]
hsv=cv2.cvtColor(c,cv2.COLOR_RGB2HSV).astype(np.float32)
S,V=hsv[...,1],hsv[...,2]
m=np.clip((150-S)/60,0,1)*np.clip((V-120)/40,0,1)
m=cv2.GaussianBlur(m,(0,0),0.8)
n,lab,st,_=cv2.connectedComponentsWithStats((m>0.5).astype(np.uint8))
keep=np.zeros(n,bool); keep[1:]=st[1:,4]>40
m=m*cv2.dilate(keep[lab].astype(np.uint8),np.ones((3,3),np.uint8))
K=3
m=cv2.resize(m,None,fx=K,fy=K,interpolation=cv2.INTER_CUBIC).clip(0,1)
lum=cv2.resize(cv2.cvtColor(c,cv2.COLOR_RGB2GRAY),None,fx=K,fy=K,interpolation=cv2.INTER_CUBIC).astype(np.float32)
# thread colour: near white, keep embroidery shading
col=np.clip(lum*1.05+10,0,255)
rgba=np.dstack([col,col,col*0.99,m*255]).astype(np.uint8)
Image.fromarray(rgba).save('/tmp/ex/script.png')
bg=np.zeros(m.shape+(3,))+np.array([200,16,46]); pv=bg*(1-m[...,None])+col[...,None]*m[...,None]
Image.fromarray(pv.astype(np.uint8)).resize((m.shape[1]//2,m.shape[0]//2)).save('/tmp/ex/script_prev.png')
