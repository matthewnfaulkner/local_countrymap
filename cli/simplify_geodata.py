import json, sys, math
src, dst, tol = sys.argv[1], sys.argv[2], float(sys.argv[3])

def dp(pts, tol):
    if len(pts) < 3: return pts
    keep = [False]*len(pts); keep[0]=keep[-1]=True
    stack=[(0,len(pts)-1)]
    while stack:
        a,b=stack.pop()
        ax,ay=pts[a]; bx,by=pts[b]; dx,dy=bx-ax,by-ay; L=math.hypot(dx,dy)
        best,bi=-1,-1
        for i in range(a+1,b):
            px,py=pts[i]
            d = math.hypot(px-ax,py-ay) if L==0 else abs(dy*px-dx*py+bx*ay-by*ax)/L
            if d>best: best,bi=d,i
        if best>tol:
            keep[bi]=True; stack+= [(a,bi),(bi,b)]
    return [p for p,k in zip(pts,keep) if k]

def area(r):
    return abs(sum(r[i][0]*r[i+1][1]-r[i+1][0]*r[i][1] for i in range(len(r)-1)))/2

def fix(r):
    out=[]
    for x,y in r:
        if x<0: x+=360          # put the Pacific in the middle (no antimeridian split)
        p=[round(x,2),round(y,2)]
        if not out or out[-1]!=p: out.append(p)
    if out[0]!=out[-1]: out.append(out[0])
    return out

d=json.load(open(src)); feats=[]
for f in d['features']:
    g=f['geometry']
    polys = g['coordinates'] if g['type']=='MultiPolygon' else [g['coordinates']]
    polys=[[fix(r) for r in p] for p in polys]
    biggest=max(area(p[0]) for p in polys)
    newpolys=[]
    for p in polys:
        outer=p[0]
        if area(outer) < 0.002 and area(outer) < biggest:  # drop specks, never a country's main shape
            continue
        rings=[]
        for i,r in enumerate(p):
            s=dp(r,tol)
            if len(s)<4: s=r if len(r)<=12 else dp(r,tol/4)
            if len(s)<4:
                if i==0: break
                continue
            rings.append(s)
        if rings: newpolys.append(rings)
    if not newpolys: continue
    geom={'type':'MultiPolygon','coordinates':newpolys} if len(newpolys)>1 else {'type':'Polygon','coordinates':newpolys[0]}
    feats.append({'type':'Feature','properties':f['properties'],'geometry':geom})
json.dump({'type':'FeatureCollection','features':feats},open(dst,'w'),separators=(',',':'))
print(len(feats),'features')
