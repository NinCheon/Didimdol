/**
 * 디딤돌 멘토링 미팅룸 — 3D 장면 엔진 (three.js)
 *
 * 메인 컴포넌트 번들(components.iife.js)과 따로 빌드한다(vite.config.meeting.ts → dist/js/meeting-room-engine.iife.js).
 * three.js 가 수백 KB 라서 미팅룸 화면에 들어올 때만 이 파일을 불러온다. 전역 이름: window.DidimdolMeetingEngine
 *
 * 화면(React 컴포넌트 MeetingRoom)과는 아래 약속으로만 이야기한다.
 *   create(container, { selfName, selfRole, reducedMotion, lowPower })
 *     → { setPeer, setSelfName, getState, focus, dispose }
 *
 *   setPeer({ name, role, x, z, ry, moving } | null)  상대 아바타를 그 자리로 부드럽게 옮긴다 (null 이면 숨긴다)
 *   getState() → { x, z, ry, moving }               서버로 보낼 내 아바타 위치
 *
 * 장면: 저녁 빛이 드는 작은 상담실 — 마주 보는 소파 두 개와 찻상, 업라이트 피아노, 책장, 화분, 큰 창(밤하늘).
 * 모든 장면은 코드로 만든다(이미지·모델 파일 없음). 머리 위 이름표는 캔버스에 글자를 그린 스프라이트다.
 * 조작: 바닥을 누르면 걸어가고, 소파를 누르면 가서 앉는다. W·A·S·D / 방향키로 걷고, 끌어서 둘러보고, 휠로 당긴다.
 */
import {
  AmbientLight,
  BoxGeometry,
  CanvasTexture,
  CircleGeometry,
  Clock,
  Color,
  ConeGeometry,
  CylinderGeometry,
  DirectionalLight,
  DoubleSide,
  Group,
  HemisphereLight,
  IcosahedronGeometry,
  MathUtils,
  Mesh,
  MeshBasicMaterial,
  MeshLambertMaterial,
  PCFSoftShadowMap,
  PerspectiveCamera,
  Plane,
  PlaneGeometry,
  PointLight,
  Raycaster,
  RingGeometry,
  Scene,
  SphereGeometry,
  Sprite,
  SpriteMaterial,
  SRGBColorSpace,
  TorusGeometry,
  Vector2,
  Vector3,
  WebGLRenderer,
} from 'three';

/** 방 크기 (안쪽 벽면까지의 반폭) */
export const ROOM = { hx: 6.2, hz: 5.0, wallH: 3.1 };

const SPEED = 2.6; // m/s

/** 앉을 자리 — 찻상을 가운데 두고 마주 본다 (멘티 왼쪽 · 멘토 오른쪽) */
export const SEATS = {
  mentee: { x: -1.75, z: 0.2, face: Math.PI / 2 },
  mentor: { x: 1.75, z: 0.2, face: -Math.PI / 2 },
};

/** 처음 서 있는 자리 (문 쪽) */
export const SPAWN = {
  mentee: { x: -1.2, z: 3.4 },
  mentor: { x: 1.2, z: 3.4 },
};

/** 역할별 몸 색 — 멘티는 새싹 초록, 멘토는 따뜻한 살구색 */
export const ROLE_COLORS = {
  mentee: { body: '#9ad9b8', foot: '#7cc59f', leaf: '#5fbf7d' },
  mentor: { body: '#f6c9a0', foot: '#e7ad7e', leaf: '#7fb069' },
};

/** 걸어 다닐 수 없는 곳 (가구) — { x, z, r } */
export const OBSTACLES = [
  { x: 0, z: 0.2, r: 0.75 }, // 찻상
  { x: -2.55, z: 0.2, r: 0.7 }, // 멘티 소파 등받이 쪽
  { x: 2.55, z: 0.2, r: 0.7 }, // 멘토 소파 등받이 쪽
  { x: -4.6, z: -3.9, r: 1.1 }, // 피아노
  { x: 4.7, z: -4.1, r: 0.9 }, // 책장
  { x: 5.3, z: 3.9, r: 0.5 }, // 화분
  { x: -5.4, z: 1.8, r: 0.45 }, // 스탠드
];

/** 방 안·가구 밖으로 위치를 고친다 (화면·테스트가 같은 규칙을 쓴다) */
export function clampToRoom(x, z) {
  const m = 0.45;
  let nx = MathUtils.clamp(x, -ROOM.hx + m, ROOM.hx - m);
  let nz = MathUtils.clamp(z, -ROOM.hz + m, ROOM.hz - m);
  for (const o of OBSTACLES) {
    const dx = nx - o.x;
    const dz = nz - o.z;
    const d = Math.hypot(dx, dz);
    const min = o.r + 0.32;
    if (d < min) {
      const k = d < 1e-4 ? 1 : min / d;
      nx = o.x + (d < 1e-4 ? min : dx * k);
      nz = o.z + (d < 1e-4 ? 0 : dz * k);
    }
  }
  return { x: nx, z: nz };
}

/** 이 위치가 어느 자리 앞인지 (앉을 만큼 가까우면 자리 이름, 아니면 null) */
export function seatAt(x, z) {
  for (const [id, s] of Object.entries(SEATS)) {
    if (Math.hypot(x - s.x, z - s.z) < 0.4) return id;
  }
  return null;
}

/** 이름표 글자 정리 — 20자까지, 줄바꿈·제어 문자 없이 */
export function labelText(name) {
  const clean = String(name ?? '').replace(/[\u0000-\u001f\u007f]/g, ' ').replace(/\s+/g, ' ').trim();
  return Array.from(clean).slice(0, 20).join('');
}

export function create(container, options = {}) {
  const opts = { reducedMotion: false, lowPower: false, selfRole: 'mentee', selfName: '', ...options };
  const disposables = [];
  const track = (o) => {
    disposables.push(o);
    return o;
  };
  const lambert = (color, extra = {}) => track(new MeshLambertMaterial({ color, flatShading: true, ...extra }));

  // ---------------------------------------------------------------- 렌더러·카메라
  const renderer = new WebGLRenderer({ antialias: !opts.lowPower, alpha: false, powerPreference: 'high-performance' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, opts.lowPower ? 1.25 : 2));
  renderer.outputColorSpace = SRGBColorSpace;
  renderer.shadowMap.enabled = !opts.lowPower;
  renderer.shadowMap.type = PCFSoftShadowMap;
  renderer.domElement.style.display = 'block';
  renderer.domElement.style.width = '100%';
  renderer.domElement.style.height = '100%';
  renderer.domElement.style.touchAction = 'none';
  container.appendChild(renderer.domElement);

  const scene = new Scene();
  scene.background = new Color('#2a2438');
  const camera = new PerspectiveCamera(48, 1, 0.1, 80);

  // ---------------------------------------------------------------- 빛 — 저녁의 따뜻한 실내
  scene.add(new HemisphereLight('#ffe9cf', '#5a4636', 0.85));
  scene.add(new AmbientLight('#ffffff', 0.18));
  const key = new DirectionalLight('#ffe2bd', 1.1);
  key.position.set(-4, 8, 6);
  key.castShadow = !opts.lowPower;
  key.shadow.mapSize.set(1024, 1024);
  Object.assign(key.shadow.camera, { left: -8, right: 8, top: 8, bottom: -8, near: 1, far: 30 });
  key.shadow.bias = -0.0008;
  scene.add(key);
  const lampLight = new PointLight('#ffc477', 9, 9, 1.8);
  lampLight.position.set(-5.4, 2.0, 1.8);
  scene.add(lampLight);
  const candleLight = new PointLight('#ffb35c', 2.2, 4, 2);
  candleLight.position.set(0, 0.9, 0.2);
  scene.add(candleLight);

  // ---------------------------------------------------------------- 방
  const { hx, hz, wallH } = ROOM;
  const floorMat = lambert('#b98a61');
  const floor = new Mesh(track(new BoxGeometry(hx * 2 + 0.4, 0.2, hz * 2 + 0.4)), floorMat);
  floor.position.y = -0.1;
  floor.receiveShadow = true;
  scene.add(floor);
  // 마루 줄눈
  const seamMat = track(new MeshBasicMaterial({ color: '#a37650' }));
  for (let x = -hx + 0.9; x < hx; x += 0.9) {
    const seam = new Mesh(track(new PlaneGeometry(0.02, hz * 2)), seamMat);
    seam.rotation.x = -Math.PI / 2;
    seam.position.set(x, 0.002, 0);
    scene.add(seam);
  }
  // 둥근 러그
  const rug = new Mesh(track(new CircleGeometry(2.6, 48)), lambert('#d9c3a5'));
  rug.rotation.x = -Math.PI / 2;
  rug.position.set(0, 0.006, 0.2);
  rug.receiveShadow = true;
  scene.add(rug);
  const rugRing = new Mesh(track(new RingGeometry(2.2, 2.35, 48)), lambert('#b98f74'));
  rugRing.rotation.x = -Math.PI / 2;
  rugRing.position.set(0, 0.008, 0.2);
  scene.add(rugRing);

  // 벽 — 카메라 쪽 벽은 흐려져 안이 보인다
  const wallFaders = [];
  const addWall = (w, d, x, z, test, color = '#efe4d6') => {
    const mat = lambert(color, { transparent: true });
    const wall = new Mesh(track(new BoxGeometry(w, wallH, d)), mat);
    wall.position.set(x, wallH / 2, z);
    wall.receiveShadow = true;
    scene.add(wall);
    wallFaders.push({ mats: [mat], test, shown: 1 });
    return wall;
  };
  addWall(hx * 2 + 0.4, 0.2, 0, -hz - 0.1, (c) => c.z < -hz + 1);
  addWall(hx * 2 + 0.4, 0.2, 0, hz + 0.1, (c) => c.z > hz - 1);
  addWall(0.2, hz * 2, -hx - 0.1, 0, (c) => c.x < -hx + 1, '#e8dccd');
  addWall(0.2, hz * 2, hx + 0.1, 0, (c) => c.x > hx - 1, '#e8dccd');
  // 걸레받이
  const trimMat = lambert('#8a6446');
  [[hx * 2, 0.16, 0.04, 0, -hz + 0.02], [0.04, 0.16, hz * 2, -hx + 0.02, 0]].forEach(([w, h, d, x, z]) => {
    const trim = new Mesh(track(new BoxGeometry(w, h, d)), trimMat);
    trim.position.set(x, 0.08, z);
    scene.add(trim);
  });

  // 큰 창 — 밤하늘과 별
  const windowGroup = new Group();
  const sky = (() => {
    if (typeof document === 'undefined') return lambert('#283a66');
    const c = document.createElement('canvas');
    c.width = 256;
    c.height = 160;
    const g = c.getContext('2d');
    if (!g) return lambert('#283a66');
    const grad = g.createLinearGradient(0, 0, 0, 160);
    grad.addColorStop(0, '#16213f');
    grad.addColorStop(0.65, '#3b3f72');
    grad.addColorStop(1, '#a2717d');
    g.fillStyle = grad;
    g.fillRect(0, 0, 256, 160);
    let s = 7;
    const rnd = () => ((s = (s * 1664525 + 1013904223) >>> 0) / 4294967296);
    for (let i = 0; i < 70; i++) {
      g.fillStyle = `rgba(255,255,240,${0.4 + rnd() * 0.6})`;
      g.fillRect(rnd() * 256, rnd() * 110, rnd() < 0.15 ? 2 : 1, rnd() < 0.15 ? 2 : 1);
    }
    g.fillStyle = '#fff6d8';
    g.beginPath();
    g.arc(200, 34, 12, 0, Math.PI * 2);
    g.fill();
    const tex = track(new CanvasTexture(c));
    tex.colorSpace = SRGBColorSpace;
    return track(new MeshBasicMaterial({ map: tex }));
  })();
  const pane = new Mesh(track(new PlaneGeometry(4.2, 1.9)), sky);
  pane.position.set(0.6, 1.75, -hz + 0.02);
  windowGroup.add(pane);
  const frameMat = lambert('#f7f1e8');
  [[4.44, 0.12, 0.6, 2.76], [4.44, 0.12, 0.6, 0.74], [0.12, 2.1, -1.56, 1.75], [0.12, 2.1, 2.76, 1.75], [0.08, 1.9, 0.6, 1.75], [4.2, 0.08, 0.6, 1.75]].forEach(([w, h, x, y]) => {
    const bar = new Mesh(track(new BoxGeometry(w, h, 0.08)), frameMat);
    bar.position.set(x, y, -hz + 0.05);
    windowGroup.add(bar);
  });
  // 커튼
  const curtainMat = lambert('#c98f86');
  [-2.05, 3.25].forEach((x) => {
    const curtain = new Mesh(track(new BoxGeometry(0.55, 2.5, 0.1)), curtainMat);
    curtain.position.set(x, 1.65, -hz + 0.12);
    windowGroup.add(curtain);
  });
  scene.add(windowGroup);
  wallFaders[0].mats.push(...windowGroup.children.map((m) => m.material).filter((m) => m !== sky));

  // 액자 (왼쪽 벽) — 언덕과 해
  const art = new Group();
  const artFrame = new Mesh(track(new BoxGeometry(0.06, 1.0, 1.4)), lambert('#7a5a3f'));
  const artCanvas = new Mesh(track(new PlaneGeometry(1.24, 0.84)), lambert('#f3e3c6'));
  artCanvas.rotation.y = Math.PI / 2;
  artCanvas.position.x = 0.04;
  const hill = new Mesh(track(new CircleGeometry(0.5, 24, 0, Math.PI)), lambert('#8fbf8a'));
  hill.rotation.y = Math.PI / 2;
  hill.position.set(0.045, -0.4, 0.1);
  const sunDot = new Mesh(track(new CircleGeometry(0.11, 18)), lambert('#f2a65a'));
  sunDot.rotation.y = Math.PI / 2;
  sunDot.position.set(0.045, 0.15, -0.3);
  art.add(artFrame, artCanvas, hill, sunDot);
  art.position.set(-hx + 0.04, 1.85, -1.2);
  scene.add(art);
  wallFaders[2].mats.push(artFrame.material, artCanvas.material, hill.material, sunDot.material);

  // ---------------------------------------------------------------- 가구
  const seatObjects = {}; // 자리 id → Object3D (누르면 가서 앉는다)
  const shadowAll = (g) => g.traverse((o) => { if (o.isMesh) { o.castShadow = true; o.receiveShadow = true; } });

  function sofa(color, x, z, rotY) {
    const g = new Group();
    const fabric = lambert(color);
    const base = new Mesh(track(new BoxGeometry(1.0, 0.42, 1.5)), fabric);
    base.position.y = 0.21;
    const cushion = new Mesh(track(new BoxGeometry(0.9, 0.14, 1.36)), lambert(new Color(color).offsetHSL(0, 0, 0.06).getStyle()));
    cushion.position.y = 0.49;
    const back = new Mesh(track(new BoxGeometry(0.28, 0.75, 1.5)), fabric);
    back.position.set(-0.36, 0.72, 0);
    const armL = new Mesh(track(new BoxGeometry(1.0, 0.3, 0.18)), fabric);
    armL.position.set(0, 0.57, 0.75);
    const armR = armL.clone();
    armR.position.z = -0.75;
    const legMat = lambert('#5c4331');
    [[0.42, 0.66], [0.42, -0.66], [-0.42, 0.66], [-0.42, -0.66]].forEach(([lx, lz]) => {
      const leg = new Mesh(track(new CylinderGeometry(0.04, 0.04, 0.08, 8)), legMat);
      leg.position.set(lx, 0.02, lz);
      g.add(leg);
    });
    g.add(base, cushion, back, armL, armR);
    g.position.set(x, 0, z);
    g.rotation.y = rotY;
    shadowAll(g);
    scene.add(g);
    return g;
  }
  seatObjects.mentee = sofa('#7fa58f', -2.35, 0.2, 0);
  seatObjects.mentor = sofa('#c48d7a', 2.35, 0.2, Math.PI);

  // 찻상 — 찻잔 둘과 작은 초
  const table = new Group();
  const wood = lambert('#8b6445');
  const top = new Mesh(track(new CylinderGeometry(0.62, 0.62, 0.07, 32)), wood);
  top.position.y = 0.48;
  const stem = new Mesh(track(new CylinderGeometry(0.08, 0.12, 0.45, 12)), wood);
  stem.position.y = 0.23;
  const foot = new Mesh(track(new CylinderGeometry(0.34, 0.38, 0.04, 24)), wood);
  foot.position.y = 0.02;
  table.add(top, stem, foot);
  const cupMat = lambert('#fbf7f0');
  const teaMat = lambert('#b5794a');
  [-0.32, 0.32].forEach((cx) => {
    const cup = new Mesh(track(new CylinderGeometry(0.07, 0.055, 0.09, 14)), cupMat);
    cup.position.set(cx, 0.56, 0.08);
    const tea = new Mesh(track(new CircleGeometry(0.06, 14)), teaMat);
    tea.rotation.x = -Math.PI / 2;
    tea.position.set(cx, 0.6, 0.08);
    const handle = new Mesh(track(new TorusGeometry(0.03, 0.01, 6, 12)), cupMat);
    handle.position.set(cx + (cx < 0 ? -0.08 : 0.08), 0.56, 0.08);
    handle.rotation.y = Math.PI / 2;
    table.add(cup, tea, handle);
  });
  const candle = new Mesh(track(new CylinderGeometry(0.045, 0.045, 0.1, 12)), lambert('#f6efe2'));
  candle.position.set(0, 0.565, -0.18);
  const flameMat = track(new MeshBasicMaterial({ color: '#ffcf7a' }));
  const flame = new Mesh(track(new ConeGeometry(0.022, 0.06, 8)), flameMat);
  flame.position.set(0, 0.645, -0.18);
  table.add(candle, flame);
  table.position.set(0, 0, 0.2);
  shadowAll(table);
  flame.castShadow = false;
  scene.add(table);

  // 업라이트 피아노 (왼쪽 뒤 구석)
  const piano = new Group();
  const lacquer = lambert('#2b2224');
  const body = new Mesh(track(new BoxGeometry(1.7, 1.25, 0.62)), lacquer);
  body.position.y = 0.66;
  const shelf = new Mesh(track(new BoxGeometry(1.6, 0.08, 0.36)), lacquer);
  shelf.position.set(0, 0.74, 0.46);
  const keys = new Mesh(track(new BoxGeometry(1.5, 0.03, 0.2)), lambert('#f8f4ea'));
  keys.position.set(0, 0.795, 0.5);
  piano.add(body, shelf, keys);
  const blackKeyMat = lambert('#111111');
  for (let i = 0; i < 21; i++) {
    if ([2, 6, 9, 13, 16, 20].includes(i)) continue;
    const bk = new Mesh(track(new BoxGeometry(0.035, 0.03, 0.11)), blackKeyMat);
    bk.position.set(-0.72 + i * 0.07, 0.82, 0.45);
    piano.add(bk);
  }
  const bench = new Mesh(track(new BoxGeometry(0.9, 0.08, 0.36)), lacquer);
  bench.position.set(0, 0.46, 1.0);
  piano.add(bench);
  [[-0.38, 0.86], [0.38, 0.86], [-0.38, 1.14], [0.38, 1.14]].forEach(([lx, lz]) => {
    const leg = new Mesh(track(new BoxGeometry(0.05, 0.44, 0.05)), lacquer);
    leg.position.set(lx, 0.22, lz);
    piano.add(leg);
  });
  // 악보
  const sheet = new Mesh(track(new PlaneGeometry(0.42, 0.3)), lambert('#fffdf6', { side: DoubleSide }));
  sheet.position.set(0, 1.08, 0.33);
  sheet.rotation.x = -0.25;
  piano.add(sheet);
  piano.position.set(-4.6, 0, -4.5);
  shadowAll(piano);
  scene.add(piano);

  // 책장 (오른쪽 뒤)
  const shelfGroup = new Group();
  const shelfWood = lambert('#9a7352');
  const carcass = new Mesh(track(new BoxGeometry(1.5, 2.3, 0.45)), shelfWood);
  carcass.position.y = 1.15;
  shelfGroup.add(carcass);
  const bookColors = ['#c06c5b', '#5f8fa8', '#e2b85c', '#7a9e6e', '#8f6fa6', '#d98c5f'];
  let seed = 11;
  const rnd = () => ((seed = (seed * 1664525 + 1013904223) >>> 0) / 4294967296);
  [0.45, 1.05, 1.65].forEach((y) => {
    let x = -0.62;
    while (x < 0.6) {
      const w = 0.06 + rnd() * 0.05;
      const h = 0.32 + rnd() * 0.16;
      const book = new Mesh(track(new BoxGeometry(w, h, 0.3)), lambert(bookColors[Math.floor(rnd() * bookColors.length)]));
      book.position.set(x + w / 2, y + h / 2, 0.1);
      shelfGroup.add(book);
      x += w + 0.01;
    }
  });
  shelfGroup.position.set(4.7, 0, -4.6);
  shadowAll(shelfGroup);
  scene.add(shelfGroup);

  // 화분 (오른쪽 앞) · 스탠드 (왼쪽)
  const plant = new Group();
  const pot = new Mesh(track(new CylinderGeometry(0.32, 0.24, 0.5, 16)), lambert('#c9784e'));
  pot.position.y = 0.25;
  plant.add(pot);
  const leafMat = lambert('#5c9a5e');
  for (let i = 0; i < 7; i++) {
    const leaf = new Mesh(track(new IcosahedronGeometry(0.32, 0)), leafMat);
    const a = (i / 7) * Math.PI * 2;
    leaf.position.set(Math.cos(a) * 0.22, 0.85 + (i % 3) * 0.22, Math.sin(a) * 0.22);
    leaf.scale.set(0.8, 1.2, 0.8);
    plant.add(leaf);
  }
  plant.position.set(5.3, 0, 3.9);
  shadowAll(plant);
  scene.add(plant);

  const lamp = new Group();
  const lampPole = new Mesh(track(new CylinderGeometry(0.03, 0.03, 1.7, 8)), lambert('#3b3330'));
  lampPole.position.y = 0.85;
  const lampBase = new Mesh(track(new CylinderGeometry(0.22, 0.25, 0.05, 16)), lambert('#3b3330'));
  const shadeMat = lambert('#f6e2bf', { emissive: new Color('#c98a3a'), emissiveIntensity: 0.55 });
  const shade = new Mesh(track(new CylinderGeometry(0.22, 0.34, 0.36, 18, 1, true)), shadeMat);
  shade.position.y = 1.8;
  shade.material.side = DoubleSide;
  lamp.add(lampPole, lampBase, shade);
  lamp.position.set(-5.4, 0, 1.8);
  shadowAll(lamp);
  scene.add(lamp);

  // ---------------------------------------------------------------- 아바타 (새싹 친구)
  function makeSprout(colors) {
    const root = new Group();
    const figure = new Group();
    const bodyMat = lambert(colors.body);
    const BODY_Y = 0.6;
    const torso = new Mesh(track(new SphereGeometry(0.5, 28, 20)), bodyMat);
    torso.scale.set(1, 0.92, 0.95);
    torso.position.y = BODY_Y;
    torso.castShadow = true;
    const eyeMat = track(new MeshBasicMaterial({ color: '#2f3b36' }));
    const eyeGeo = track(new SphereGeometry(0.055, 10, 8));
    const eyeL = new Mesh(eyeGeo, eyeMat);
    eyeL.position.set(-0.14, BODY_Y + 0.12, 0.43);
    const eyeR = eyeL.clone();
    eyeR.position.x = 0.14;
    const cheekMat = track(new MeshBasicMaterial({ color: '#f3a9a0' }));
    const cheekL = new Mesh(track(new SphereGeometry(0.06, 10, 8)), cheekMat);
    cheekL.position.set(-0.25, BODY_Y + 0.02, 0.39);
    cheekL.scale.set(1.3, 0.65, 0.4);
    const cheekR = cheekL.clone();
    cheekR.position.x = 0.25;
    const stalk = new Mesh(track(new CylinderGeometry(0.03, 0.045, 0.26, 8)), lambert('#4c9b62'));
    stalk.position.y = BODY_Y + 0.55;
    const leafGeo = track(new SphereGeometry(0.17, 12, 10));
    const leafM = lambert(colors.leaf);
    const leaves = [-1, 1].map((side) => {
      const pivot = new Group();
      const leaf = new Mesh(leafGeo, leafM);
      leaf.scale.set(1.5, 0.4, 0.85);
      leaf.position.x = side * 0.22;
      pivot.add(leaf);
      pivot.position.y = BODY_Y + 0.67;
      pivot.rotation.z = side * -0.35;
      return pivot;
    });
    const armGeo = track(new SphereGeometry(0.12, 14, 10));
    const arms = [-1, 1].map((side) => {
      const pivot = new Group();
      pivot.position.set(side * 0.4, BODY_Y + 0.08, 0.04);
      const arm = new Mesh(armGeo, bodyMat);
      arm.scale.set(0.85, 1.55, 0.85);
      arm.position.y = -0.15;
      arm.castShadow = true;
      pivot.add(arm);
      pivot.rotation.z = side * 0.32;
      return pivot;
    });
    const footMat = lambert(colors.foot);
    const feet = [-1, 1].map((side) => {
      const f = new Mesh(track(new SphereGeometry(0.14, 14, 10)), footMat);
      f.scale.set(1, 0.6, 1.25);
      f.position.set(side * 0.2, 0.08, 0.06);
      return f;
    });
    figure.add(torso, eyeL, eyeR, cheekL, cheekR, stalk, ...leaves, ...arms, ...feet);
    const blob = new Mesh(track(new CircleGeometry(0.52, 24)), track(new MeshBasicMaterial({ color: '#000000', transparent: true, opacity: 0.2 })));
    blob.rotation.x = -Math.PI / 2;
    blob.position.y = 0.012;
    root.add(figure, blob);
    return { root, figure, arms, feet, leaves };
  }

  // 머리 위 이름표 — 둥근 알약 모양 바탕에 이름, 역할 점
  function makeNameTag(name, role) {
    const material = track(new SpriteMaterial({ transparent: true, depthTest: false }));
    const sprite = new Sprite(material);
    sprite.renderOrder = 10;
    sprite.position.y = 1.72;
    const draw = (text) => {
      if (typeof document === 'undefined') return;
      const label = labelText(text) || ' ';
      const c = document.createElement('canvas');
      const g = c.getContext('2d');
      if (!g) return;
      const font = "bold 44px 'Pretendard Variable', 'Pretendard', system-ui, sans-serif";
      g.font = font;
      const w = Math.ceil(Math.min(g.measureText(label).width, 560)) + 96;
      c.width = w;
      c.height = 84;
      const ctx = c.getContext('2d');
      ctx.font = font;
      ctx.fillStyle = 'rgba(255,255,255,0.94)';
      const r = 40;
      ctx.beginPath();
      ctx.moveTo(r, 2);
      ctx.arcTo(w - 2, 2, w - 2, 82, r);
      ctx.arcTo(w - 2, 82, 2, 82, r);
      ctx.arcTo(2, 82, 2, 2, r);
      ctx.arcTo(2, 2, w - 2, 2, r);
      ctx.closePath();
      ctx.fill();
      ctx.fillStyle = role === 'mentor' ? '#e08a5c' : '#2f9e6f';
      ctx.beginPath();
      ctx.arc(40, 42, 11, 0, Math.PI * 2);
      ctx.fill();
      ctx.fillStyle = '#2b2a28';
      ctx.textBaseline = 'middle';
      ctx.fillText(label, 62, 44, w - 80);
      const old = material.map;
      const tex = track(new CanvasTexture(c));
      tex.colorSpace = SRGBColorSpace;
      material.map = tex;
      material.needsUpdate = true;
      old?.dispose();
      const height = 0.34;
      sprite.scale.set((w / 84) * height, height, 1);
    };
    draw(name);
    return { sprite, draw };
  }

  const selfRole = opts.selfRole === 'mentor' ? 'mentor' : 'mentee';
  const peerRole = selfRole === 'mentor' ? 'mentee' : 'mentor';
  const me = makeSprout(ROLE_COLORS[selfRole]);
  const myTag = makeNameTag(opts.selfName, selfRole);
  me.root.add(myTag.sprite);
  const spawn = SPAWN[selfRole];
  me.root.position.set(spawn.x, 0, spawn.z);
  me.root.rotation.y = Math.PI;
  scene.add(me.root);

  const peer = makeSprout(ROLE_COLORS[peerRole]);
  const peerTag = makeNameTag('', peerRole);
  peer.root.add(peerTag.sprite);
  peer.root.visible = false;
  scene.add(peer.root);
  const peerState = { has: false, name: '', target: new Vector3(), ry: 0, moving: false };

  // 목적지 표시
  const marker = new Mesh(track(new RingGeometry(0.25, 0.36, 24)), track(new MeshBasicMaterial({ color: '#fff6e0', transparent: true, opacity: 0.85, side: DoubleSide })));
  marker.rotation.x = -Math.PI / 2;
  marker.position.y = 0.02;
  marker.visible = false;
  scene.add(marker);

  // ---------------------------------------------------------------- 상태·이동
  const target = new Vector3();
  let hasTarget = false;
  let seatTarget = null; // 가서 앉을 자리
  let sitting = null; // 앉아 있는 자리
  let moving = false;
  const keysDown = new Set();

  function walkTo(x, z, seat = null) {
    const p = clampToRoom(x, z);
    target.set(p.x, 0, p.z);
    hasTarget = true;
    seatTarget = seat;
    sitting = null;
    marker.position.set(p.x, 0.02, p.z);
    marker.visible = !seat;
  }
  function walkToSeat(id) {
    const s = SEATS[id];
    if (!s) return;
    walkTo(s.x, s.z, id);
    target.set(s.x, 0, s.z); // 자리는 가구 옆이라 고치지 않는다
  }

  // ---------------------------------------------------------------- 카메라 조작
  const cam = { azimuth: 0, elevation: 0.72, distance: 9.5 };
  const camTarget = new Vector3(0, 0.8, 0.6);
  const pointers = new Map();
  let drag = null;
  let pinchStart = null;
  const raycaster = new Raycaster();
  const ndc = new Vector2();
  const groundPlane = new Plane(new Vector3(0, 1, 0), 0);

  function pick(clientX, clientY) {
    const rect = renderer.domElement.getBoundingClientRect();
    ndc.set(((clientX - rect.left) / rect.width) * 2 - 1, -((clientY - rect.top) / rect.height) * 2 + 1);
    raycaster.setFromCamera(ndc, camera);
    for (const [id, obj] of Object.entries(seatObjects)) {
      if (raycaster.intersectObject(obj, true).length) {
        walkToSeat(id);
        return;
      }
    }
    const hit = new Vector3();
    if (raycaster.ray.intersectPlane(groundPlane, hit)) walkTo(hit.x, hit.z);
  }

  const el = renderer.domElement;
  const onPointerDown = (e) => {
    el.setPointerCapture?.(e.pointerId);
    pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (pointers.size === 1) {
      drag = { x: e.clientX, y: e.clientY, sx: e.clientX, sy: e.clientY, t: performance.now(), moved: false };
    } else if (pointers.size === 2) {
      const [a, b] = [...pointers.values()];
      pinchStart = { d: Math.hypot(a.x - b.x, a.y - b.y), distance: cam.distance };
      drag = null;
    }
  };
  const onPointerMove = (e) => {
    if (!pointers.has(e.pointerId)) return;
    pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (pointers.size === 2 && pinchStart) {
      const [a, b] = [...pointers.values()];
      const d = Math.hypot(a.x - b.x, a.y - b.y);
      cam.distance = MathUtils.clamp(pinchStart.distance * (pinchStart.d / Math.max(d, 1)), 5, 14);
      return;
    }
    if (!drag) return;
    const dx = e.clientX - drag.x;
    const dy = e.clientY - drag.y;
    if (Math.hypot(e.clientX - drag.sx, e.clientY - drag.sy) > 6) drag.moved = true;
    if (drag.moved) {
      cam.azimuth -= dx * 0.006;
      cam.elevation = MathUtils.clamp(cam.elevation + dy * 0.004, 0.3, 1.2);
    }
    drag.x = e.clientX;
    drag.y = e.clientY;
  };
  const onPointerUp = (e) => {
    pointers.delete(e.pointerId);
    if (pointers.size < 2) pinchStart = null;
    if (drag && !drag.moved && performance.now() - drag.t < 450) pick(e.clientX, e.clientY);
    drag = null;
  };
  const onWheel = (e) => {
    e.preventDefault();
    cam.distance = MathUtils.clamp(cam.distance + Math.sign(e.deltaY) * 0.7, 5, 14);
  };
  const MOVE_KEYS = { ArrowUp: 'f', KeyW: 'f', ArrowDown: 'b', KeyS: 'b', ArrowLeft: 'l', KeyA: 'l', ArrowRight: 'r', KeyD: 'r' };
  const onKeyDown = (e) => {
    const k = MOVE_KEYS[e.code];
    if (!k) return;
    e.preventDefault();
    keysDown.add(k);
    hasTarget = false;
    seatTarget = null;
    sitting = null;
    marker.visible = false;
  };
  const onKeyUp = (e) => {
    const k = MOVE_KEYS[e.code];
    if (k) keysDown.delete(k);
  };
  const onBlur = () => keysDown.clear();
  el.addEventListener('pointerdown', onPointerDown);
  el.addEventListener('pointermove', onPointerMove);
  el.addEventListener('pointerup', onPointerUp);
  el.addEventListener('pointercancel', onPointerUp);
  el.addEventListener('wheel', onWheel, { passive: false });
  container.addEventListener('keydown', onKeyDown);
  container.addEventListener('keyup', onKeyUp);
  container.addEventListener('focusout', onBlur);

  // ---------------------------------------------------------------- 크기·보임
  const resize = () => {
    const width = Math.max(container.clientWidth, 1);
    const height = Math.max(container.clientHeight, 1);
    renderer.setSize(width, height, false);
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
  };
  resize();
  const ro = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(resize) : null;
  ro?.observe(container);
  let visible = true;
  const io = typeof IntersectionObserver !== 'undefined'
    ? new IntersectionObserver((entries) => { visible = entries.some((en) => en.isIntersecting); })
    : null;
  io?.observe(container);

  // ---------------------------------------------------------------- 자세
  function pose(sprout, state, t, seatFace) {
    const { figure, arms, feet, leaves } = sprout;
    if (state === 'sit') {
      figure.position.y = 0.2;
      figure.rotation.x = -0.08;
      feet.forEach((f, i) => { f.position.z = 0.36; f.position.y = 0.12; f.position.x = i === 0 ? -0.2 : 0.2; });
      arms[0].rotation.set(-0.5, 0, -0.25);
      arms[1].rotation.set(-0.5, 0, 0.25);
      if (seatFace !== undefined) sprout.root.rotation.y = MathUtils.lerp(sprout.root.rotation.y, seatFace, 0.2);
    } else if (state === 'walk') {
      const s = Math.sin(t * 9);
      figure.position.y = Math.abs(Math.sin(t * 9)) * 0.08;
      figure.rotation.x = 0;
      feet[0].position.set(-0.2, 0.08, 0.06 + s * 0.12);
      feet[1].position.set(0.2, 0.08, 0.06 - s * 0.12);
      arms[0].rotation.set(s * 0.5, 0, -0.32);
      arms[1].rotation.set(-s * 0.5, 0, 0.32);
    } else {
      const breathe = opts.reducedMotion ? 0 : Math.sin(t * 2) * 0.012;
      figure.position.y = breathe;
      figure.rotation.x = 0;
      feet[0].position.set(-0.2, 0.08, 0.06);
      feet[1].position.set(0.2, 0.08, 0.06);
      arms[0].rotation.set(0, 0, -0.32);
      arms[1].rotation.set(0, 0, 0.32);
    }
    leaves[0].rotation.z = 0.35 + (opts.reducedMotion ? 0 : Math.sin(t * 1.6) * 0.06);
    leaves[1].rotation.z = -0.35 - (opts.reducedMotion ? 0 : Math.sin(t * 1.6) * 0.06);
  }

  // ---------------------------------------------------------------- 루프
  const clock = new Clock();
  let raf = 0;
  let elapsed = 0;
  const tmp = new Vector3();
  const forward = new Vector3();
  const rightV = new Vector3();

  function step(dt) {
    elapsed += dt;
    moving = false;
    const pos = me.root.position;

    if (keysDown.size) {
      forward.set(-Math.sin(cam.azimuth), 0, -Math.cos(cam.azimuth));
      rightV.set(-forward.z, 0, forward.x);
      tmp.set(0, 0, 0);
      if (keysDown.has('f')) tmp.add(forward);
      if (keysDown.has('b')) tmp.sub(forward);
      if (keysDown.has('r')) tmp.add(rightV);
      if (keysDown.has('l')) tmp.sub(rightV);
      if (tmp.lengthSq() > 0) {
        tmp.normalize().multiplyScalar(SPEED * dt);
        const p = clampToRoom(pos.x + tmp.x, pos.z + tmp.z);
        pos.set(p.x, 0, p.z);
        me.root.rotation.y = Math.atan2(tmp.x, tmp.z);
        moving = true;
      }
    } else if (hasTarget) {
      tmp.subVectors(target, pos).setY(0);
      const d = tmp.length();
      if (d < 0.06) {
        hasTarget = false;
        marker.visible = false;
        if (seatTarget) {
          pos.set(SEATS[seatTarget].x, 0, SEATS[seatTarget].z);
          sitting = seatTarget;
          seatTarget = null;
        }
      } else {
        tmp.multiplyScalar(Math.min(1, (SPEED * dt) / d));
        if (seatTarget) {
          pos.add(tmp);
        } else {
          const p = clampToRoom(pos.x + tmp.x, pos.z + tmp.z);
          if (Math.hypot(p.x - pos.x, p.z - pos.z) < SPEED * dt * 0.1) {
            hasTarget = false; // 가구에 막혔다
            marker.visible = false;
          }
          pos.set(p.x, 0, p.z);
        }
        me.root.rotation.y = Math.atan2(tmp.x, tmp.z);
        moving = true;
      }
    }
    pose(me, sitting ? 'sit' : moving ? 'walk' : 'idle', elapsed, sitting ? SEATS[sitting].face : undefined);

    // 상대 — 받은 자리로 부드럽게 다가간다
    if (peerState.has) {
      const pp = peer.root.position;
      tmp.subVectors(peerState.target, pp).setY(0);
      const d = tmp.length();
      const peerWalking = d > 0.05;
      if (d > 4) {
        pp.copy(peerState.target); // 너무 멀면 바로 옮긴다 (처음 보일 때 등)
      } else if (peerWalking) {
        tmp.multiplyScalar(Math.min(1, (SPEED * 1.15 * dt) / d));
        pp.add(tmp);
        peer.root.rotation.y = Math.atan2(tmp.x, tmp.z);
      }
      const seat = !peerWalking && !peerState.moving ? seatAt(pp.x, pp.z) : null;
      if (!peerWalking && !seat) peer.root.rotation.y = MathUtils.lerp(peer.root.rotation.y, peerState.ry, 0.15);
      pose(peer, seat ? 'sit' : peerWalking || peerState.moving ? 'walk' : 'idle', elapsed + 1.3, seat ? SEATS[seat].face : undefined);
    }

    // 촛불·스탠드가 살짝 흔들린다
    if (!opts.reducedMotion) {
      const flicker = 0.85 + Math.sin(elapsed * 13) * 0.05 + Math.sin(elapsed * 7.3) * 0.06;
      candleLight.intensity = 2.2 * flicker;
      flame.scale.y = flicker;
    }

    // 카메라 — 방 가운데와 내 아바타 사이를 본다
    tmp.set(pos.x * 0.45, 0.8, pos.z * 0.45 + 0.3);
    camTarget.lerp(tmp, opts.reducedMotion ? 1 : 0.06);
    camera.position.set(
      camTarget.x + Math.sin(cam.azimuth) * Math.cos(cam.elevation) * cam.distance,
      camTarget.y + Math.sin(cam.elevation) * cam.distance,
      camTarget.z + Math.cos(cam.azimuth) * Math.cos(cam.elevation) * cam.distance,
    );
    camera.lookAt(camTarget);

    for (const f of wallFaders) {
      const want = f.test(camera.position) ? 0.12 : 1;
      f.shown = MathUtils.lerp(f.shown, want, 0.15);
      f.mats.forEach((m) => { m.opacity = f.shown; m.depthWrite = f.shown > 0.6; });
    }
  }

  const loop = () => {
    raf = requestAnimationFrame(loop);
    const dt = Math.min(clock.getDelta(), 0.05);
    if (!visible || (typeof document !== 'undefined' && document.hidden)) return;
    step(dt);
    renderer.render(scene, camera);
  };
  loop();

  return {
    /** 상대 아바타 위치 (null 이면 숨긴다) */
    setPeer(next) {
      if (!next) {
        peerState.has = false;
        peer.root.visible = false;
        return;
      }
      const rx = Number(next.x) || 0;
      const rz = Number(next.z) || 0;
      // 소파 자리는 가구 옆이라 고치지 않는다 (고치면 앉은 상대가 자리 밖으로 밀려난다)
      const p = seatAt(rx, rz) ? { x: rx, z: rz } : clampToRoom(rx, rz);
      if (!peerState.has) peer.root.position.set(p.x, 0, p.z);
      peerState.has = true;
      peerState.target.set(p.x, 0, p.z);
      peerState.ry = Number(next.ry) || 0;
      peerState.moving = !!next.moving;
      peer.root.visible = true;
      if (typeof next.name === 'string' && next.name !== peerState.name) {
        peerState.name = next.name;
        peerTag.draw(next.name);
      }
    },
    setSelfName(name) {
      myTag.draw(name);
    },
    /** 서버로 보낼 내 위치 */
    getState() {
      return { x: me.root.position.x, z: me.root.position.z, ry: me.root.rotation.y, moving: moving || hasTarget };
    },
    sitDown() {
      walkToSeat(selfRole);
    },
    focus() {
      container.focus?.();
    },
    dispose() {
      cancelAnimationFrame(raf);
      ro?.disconnect();
      io?.disconnect();
      el.removeEventListener('pointerdown', onPointerDown);
      el.removeEventListener('pointermove', onPointerMove);
      el.removeEventListener('pointerup', onPointerUp);
      el.removeEventListener('pointercancel', onPointerUp);
      el.removeEventListener('wheel', onWheel);
      container.removeEventListener('keydown', onKeyDown);
      container.removeEventListener('keyup', onKeyUp);
      container.removeEventListener('focusout', onBlur);
      disposables.forEach((d) => d.dispose?.());
      renderer.dispose();
      renderer.domElement.remove();
    },
  };
}

/** WebGL 을 쓸 수 있는지 */
export function supported() {
  try {
    const c = document.createElement('canvas');
    return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl')));
  } catch {
    return false;
  }
}

export const version = '1.0.0';
