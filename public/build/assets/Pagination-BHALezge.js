import{c as r,j as e,C as i}from"./main-uuFjjo8D.js";/**
 * @license lucide-react v0.462.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const l=r("ChevronLeft",[["path",{d:"m15 18-6-6 6-6",key:"1wnfg3"}]]);/**
 * @license lucide-react v0.462.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const d=r("Search",[["circle",{cx:"11",cy:"11",r:"8",key:"4ej97u"}],["path",{d:"m21 21-4.3-4.3",key:"1qie3q"}]]);function u({pagination:s,onPageChange:a}){if(!s)return null;const n=Number(s.page_count||0),c=Number(s.total||0),t=Number(s.page||1);return e.jsxs("div",{className:"d-flex justify-content-end align-items-center gap-2","data-pagination":!0,children:[e.jsxs("span",{className:"text-muted small",children:[c," data · Halaman ",n?t:0," dari ",n]}),e.jsxs("button",{type:"button",className:"pager-btn",disabled:t<=1,onClick:()=>a(t-1),children:[e.jsx(l,{size:14,strokeWidth:1.5}),e.jsx("span",{children:"Sebelumnya"})]}),e.jsxs("button",{type:"button",className:"pager-btn",disabled:!n||t>=n,onClick:()=>a(t+1),children:[e.jsx("span",{children:"Berikutnya"}),e.jsx(i,{size:14,strokeWidth:1.5})]})]})}export{u as P,d as S};
