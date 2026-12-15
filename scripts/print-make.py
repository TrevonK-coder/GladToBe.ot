import numpy as np, cv2
from PIL import Image
O='/home/user/gladtobe.ot/public/img/prints/'
L=np.load('/tmp/ex/L.npy'); C=np.load('/tmp/ex/C.npy'); lum=np.load('/tmp/ex/lum.npy')
def stack(name, ink, chain_dark):
    h,w=L.shape
    a=np.maximum(L,C)
    rgb=np.zeros((h,w,3),np.float32)+np.array(ink,np.float32)
    cl=lum if chain_dark else 255-lum*0.35
    rgb=rgb*(1-C[...,None])+np.repeat(np.clip(cl,0,255)[...,None],3,2)*C[...,None]
    img=Image.fromarray(np.dstack([rgb,a*255]).astype(np.uint8)).resize((w*2//3,h*2//3),Image.LANCZOS)
    img.save(O+name,'WEBP',quality=88,method=6)
stack('stack-green.webp',(38,168,78),True)
stack('stack-white.webp',(240,236,230),True)
stack('stack-yellow.webp',(238,226,118),False)
F=np.load('/tmp/ex/F.npy')
rgb=np.zeros(F.shape+(3,),np.float32)+np.array([228,205,110],np.float32)
Image.fromarray(np.dstack([rgb,F*255]).astype(np.uint8)).resize((F.shape[1]*3//5,F.shape[0]*3//5),Image.LANCZOS).save(O+'free-gold.webp','WEBP',quality=88,method=6)
Image.open('/tmp/ex/script.png').save(O+'script-embroidery.webp','WEBP',quality=88,method=6)
