import cv2, numpy as np
from PIL import Image
P='/home/user/gladtobe.ot/public/img/'
im=np.array(Image.open(P+'gtbimg3.webp').convert('RGB'))
x0,y0,x1,y1=410,1095,760,1435
c=im[y0:y1,x0:x1]
hsv=cv2.cvtColor(c,cv2.COLOR_RGB2HSV).astype(np.float32)
H,S,V=hsv[...,0],hsv[...,1],hsv[...,2]
m=((H>12)&(H<40)&(S>70)&(V>90)).astype(np.float32)
print('ink',np.median(c[m>0.5],axis=0))
# cross/chain region: silver pixels near top centre -> inpaint
silver=((S<60)&(V>70)).astype(np.uint8)
silver=cv2.dilate(silver,np.ones((5,5),np.uint8))
silver[:, :150]=0; silver[:, 260:]=0; silver[120:,:]=0
mm=(m*255).astype(np.uint8)
mm=cv2.inpaint(mm,silver,5,cv2.INPAINT_TELEA)
m=mm.astype(np.float32)/255
K=5
m=cv2.resize(m,None,fx=K,fy=K,interpolation=cv2.INTER_CUBIC)
m=cv2.GaussianBlur(m,(0,0),3.0)
m=np.clip((m-0.5)*5+0.5,0,1)
n,lab,st,_=cv2.connectedComponentsWithStats((m>0.5).astype(np.uint8))
keep=np.zeros(n,bool); keep[1:]=st[1:,4]>K*K*8
m=m*keep[lab]
np.save('/tmp/ex/F.npy',m)
out=np.zeros(m.shape+(3,),np.float32)+24
out=out*(1-m[...,None])+np.array([232,200,92])*m[...,None]
Image.fromarray(out.astype(np.uint8)).resize((m.shape[1]//2,m.shape[0]//2)).save('/tmp/ex/free.png')
