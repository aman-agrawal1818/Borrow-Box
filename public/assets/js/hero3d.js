import * as THREE from 'three';
const host=document.querySelector('#hero3d');
if(host && !window.matchMedia('(prefers-reduced-motion: reduce)').matches){
 const scene=new THREE.Scene(); scene.background=null;
 const camera=new THREE.PerspectiveCamera(38,host.clientWidth/host.clientHeight,.1,100);camera.position.set(0,0,7);
 const renderer=new THREE.WebGLRenderer({alpha:true,antialias:true});renderer.setPixelRatio(Math.min(devicePixelRatio,2));renderer.setSize(host.clientWidth,host.clientHeight);host.appendChild(renderer.domElement);
 scene.add(new THREE.AmbientLight(0xffffff,1.1));const key=new THREE.PointLight(0xffc928,30);key.position.set(3,3,4);scene.add(key);
 const geometry=new THREE.BoxGeometry(2.1,2.1,2.1);const material=new THREE.MeshStandardMaterial({color:0x161714,metalness:.72,roughness:.25});const cube=new THREE.Mesh(geometry,material);scene.add(cube);
 const edges=new THREE.LineSegments(new THREE.EdgesGeometry(geometry),new THREE.LineBasicMaterial({color:0xffc928}));cube.add(edges);
 const ring=new THREE.Mesh(new THREE.TorusGeometry(1.75,.012,8,120),new THREE.MeshBasicMaterial({color:0xffc928,transparent:true,opacity:.65}));ring.rotation.x=.9;scene.add(ring);
 const particles=new THREE.BufferGeometry(), arr=[];for(let i=0;i<260;i++)arr.push((Math.random()-.5)*10,(Math.random()-.5)*8,(Math.random()-.5)*5);particles.setAttribute('position',new THREE.Float32BufferAttribute(arr,3));scene.add(new THREE.Points(particles,new THREE.PointsMaterial({color:0xd7ad45,size:.018,transparent:true,opacity:.65})));
 let mx=0,my=0;host.addEventListener('pointermove',e=>{const r=host.getBoundingClientRect();mx=((e.clientX-r.left)/r.width-.5)*.5;my=((e.clientY-r.top)/r.height-.5)*.35;});
 function animate(){requestAnimationFrame(animate);cube.rotation.y+=.003;cube.rotation.x+=.0015;cube.rotation.y+=(mx-cube.rotation.y)*.006;cube.rotation.x+=(my-cube.rotation.x)*.006;ring.rotation.z-=.0015;renderer.render(scene,camera);}animate();
 const resize=()=>{camera.aspect=host.clientWidth/host.clientHeight;camera.updateProjectionMatrix();renderer.setSize(host.clientWidth,host.clientHeight)};new ResizeObserver(resize).observe(host);
 if(window.gsap&&window.ScrollTrigger){gsap.to(cube.rotation,{y:Math.PI*1.5,x:Math.PI*.6,scrollTrigger:{trigger:host,start:'top top',end:'bottom top',scrub:1}});}
}
