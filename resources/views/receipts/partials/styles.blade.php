@page { margin: 14mm 12mm; }
body { font-family: 'DejaVu Sans', Arial, sans-serif; color: #111; font-size: 11px; margin: 0; }
.paper { background: #fff; color: #111; max-width: 440px; margin: 0 auto; padding: 22px; border-radius: 10px; }
.paper table { width: 100%; border-collapse: collapse; }
.paper td, .paper th { padding: 3px 0; vertical-align: top; text-align: left; }
.paper .r { text-align: right; }
.paper .c { text-align: center; }
.paper .muted { color: #666; }
.paper .logo { width: 34px; height: 34px; background: #F59E0B; color: #111; font-weight: bold; font-size: 14px; text-align: center; vertical-align: middle; }
.paper .brand { font-size: 15px; font-weight: bold; letter-spacing: .5px; padding-left: 10px; }
.paper .sub { font-size: 10px; color: #666; padding-left: 10px; }
.paper .hr { border-top: 1px dashed #999; margin: 10px 0; height: 0; }
.paper .meta td:first-child { width: 36%; color: #555; }
.paper .items th { font-size: 10px; color: #555; border-bottom: 1px solid #ccc; padding-bottom: 4px; }
.paper .items td { border-bottom: 1px dotted #ddd; padding: 4px 0; }
.paper .total td { font-size: 14px; font-weight: bold; padding-top: 6px; }
.paper .paid { border: 2px solid #16A34A; color: #16A34A; font-weight: bold; text-align: center; padding: 6px; margin-top: 10px; letter-spacing: 1px; }
.paper .demo { border: 1px solid #F59E0B; background: #FFFBEB; color: #92400E; padding: 6px; margin-top: 8px; font-size: 10px; }
.paper .foot { text-align: center; color: #666; font-size: 10px; margin-top: 12px; }

@media print {
    .no-print { display: none !important; }
    html, body { background: #fff !important; }
    .paper { box-shadow: none; border-radius: 0; max-width: none; padding: 0; }
}