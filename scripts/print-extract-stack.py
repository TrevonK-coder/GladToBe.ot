import cv2, numpy as np
from PIL import Image
P='/home/user/gladtobe.ot/public/img/'
im=np.array(Image.open(P+'banner1.png').convert('RGB'))
x0,y0,x1,y1=318,512,528,852
c=im[y0:y1,x0:x1]
hsv=cv2.cvtColor(c,cv2.COLOR_RGB2HSV).astype(np.float32)
H,S,V=hsv[...,0],hsv[...,1],hsv[...,2]
letters=((H>40)&(H<100)&(S>32)).astype(np.float32)
chain=((S<70)&(V<150)).astype(np.float32)
K=5
def up(m,blur=1.6,th=0.5):
    m=cv2.resize(m,None,fx=K,fy=K,interpolation=cv2.INTER_CUBIC)
    m=cv2.GaussianBlur(m,(0,0),blur*K/2)
    return np.clip((m-th)*6+0.5,0,1)
L=up(letters,1.0,0.45)
# drop tiny islands
n,lab,st,_=cv2.connectedComponentsWithStats((L>0.5).astype(np.uint8))
keep=np.zeros(n,bool); keep[1:]=st[1:,4]>K*K*6
L=L*keep[lab]
C=up(chain,0.8,0.45)
n,lab,st,_=cv2.connectedComponentsWithStats((C>0.5).astype(np.uint8))
keep=np.zeros(n,bool); keep[1:]=st[1:,4]>K*K*10
C=C*keep[lab]
# chain shading from photo luminance
lum=cv2.resize(cv2.cvtColor(c,cv2.COLOR_RGB2GRAY),None,fx=K,fy=K,interpolation=cv2.INTER_CUBIC).astype(np.float32)
np.save('/tmp/ex/L.npy',L); np.save('/tmp/ex/C.npy',C); np.save('/tmp/ex/lum.npy',lum)
def render(ink,bg,chainlight):
    h,w=L.shape
    out=np.zeros((h,w,3),np.float32)+np.array(bg,np.float32)
    out=out*(1-L[...,None])+np.array(ink,np.float32)*L[...,None]
    cl=np.clip(lum,0,255)[...,None]
    chaincol=np.repeat(cl,3,axis=2)*(1 if not chainlight else 1)
    out=out*(1-C[...,None])+chaincol*C[...,None]
    return out.astype(np.uint8)
Image.fromarray(np.concatenate([render((40,170,80),(226,228,222),0),render((236,232,226),(232,149,146),0),render((238,228,120),(24,24,26),0)],axis=1)).resize((3*L.shape[1]//3,L.shape[0]//3)).save('/tmp/ex/stack2.png')
print(L.shape)
