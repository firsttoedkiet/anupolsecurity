//utils/leafletConfig.ts

import L from 'leaflet';

// Icons
delete (L.Icon.Default.prototype as any)._getIconUrl;
L.Icon.Default.mergeOptions({
  iconRetinaUrl:
    "https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png",
  iconUrl: "https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png",
  shadowUrl: "https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png",
});

export const busIcon = new L.Icon({
  iconUrl: "https://cdn-icons-png.flaticon.com/512/3448/3448339.png",
  iconSize: [40, 40],
  iconAnchor: [20, 40],
  popupAnchor: [0, -40],
});

export const startIcon = L.divIcon({
  className: "marker-start",
  html: '<div style="background:#2e7d32;color:#fff;border-radius:9999px;width:28px;height:28px;display:flex;align-items:center;justify-content:center;font-weight:700;border:2px solid white;box-shadow:0 2px 5px rgba(0,0,0,0.3);">S</div>',
  iconSize: [28, 28],
  iconAnchor: [14, 14],
});

export const endIcon = L.divIcon({
  className: "marker-end",
  html: '<div style="background:#c62828;color:#fff;border-radius:9999px;width:28px;height:28px;display:flex;align-items:center;justify-content:center;font-weight:700;border:2px solid white;box-shadow:0 2px 5px rgba(0,0,0,0.3);">E</div>',
  iconSize: [28, 28],
  iconAnchor: [14, 14],
});

export const stationIcon = L.divIcon({
  className: "marker-station",
  html: '<div style="background:#1565c0;color:#fff;border-radius:50%;width:16px;height:16px;border:2px solid white;box-shadow:0 2px 5px rgba(0,0,0,0.3);"></div>',
  iconSize: [16, 16],
  iconAnchor: [8, 8],
});