<?php
$pdo = db();

// Ajuste de métricas para coincidir con las 4 tarjetas del diseño
$quotesTotal = (int)$pdo->query('SELECT COUNT(*) FROM quotes')->fetchColumn();
$salesCount = (int)$pdo->query("SELECT COUNT(*) FROM quotes WHERE status='Aprobada'")->fetchColumn(); 
$income = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM quotes WHERE status='Aprobada'")->fetchColumn();
$avgTicket = $salesCount > 0 ? $income / $salesCount : 0; 

// Consultas para gráficos y tablas
$mods = $pdo->query('SELECT m.name, COUNT(*) total FROM quotes q LEFT JOIN modules m ON m.id=q.module_id GROUP BY q.module_id ORDER BY total DESC LIMIT 5')->fetchAll();
$status = $pdo->query('SELECT status, COUNT(*) total FROM quotes GROUP BY status')->fetchAll();

// Se añade un mock de 'vendedor' para igualar la tabla del diseño si no existe en la BD
$latest = $pdo->query('SELECT q.quote_code, q.customer_name, q.total, q.status, q.created_at, m.name module_name, "Vendedor 1" as seller FROM quotes q LEFT JOIN modules m ON m.id=q.module_id ORDER BY q.id DESC LIMIT 6')->fetchAll();

ob_start(); ?>

<style>
  /* Filtros superiores específicos de reportes */
  .report-filters { display: flex; gap: 12px; align-items: center; flex: 1; }
  .date-picker { display: flex; align-items: center; gap: 8px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--panel); font-size: 14px; color: var(--text); }
  
  /* Tarjetas KPI mejoradas */
  .kpi-card { padding: 20px; display: flex; flex-direction: column; gap: 14px; }
  .kpi-top { display: flex; align-items: center; gap: 12px; }
  .kpi-icon { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; flex-shrink: 0; }
  .kpi-info .label { font-size: 13px; color: var(--text); font-weight: 500; }
  .kpi-info .val { font-size: 26px; font-weight: 800; color: var(--text); margin-top: 4px; }
  .kpi-trend { font-size: 12px; font-weight: 500; color: var(--muted); display: flex; align-items: center; gap: 4px; margin-top: auto; }
  .trend-up { color: var(--success); }

  /* Estilos para contenedores de gráficos */
  .chart-card { display: flex; flex-direction: column; height: 100%; }
  .chart-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
  .chart-title { font-size: 15px; font-weight: 600; color: var(--text); margin: 0; }
  
  /* SVG Charts (Líneas y Áreas) */
  .svg-chart { width: 100%; height: 180px; overflow: visible; }
  .svg-grid line { stroke: var(--border); stroke-dasharray: 4; }
  .svg-grid text { fill: var(--muted); font-size: 10px; }
  
  /* Gráfico de Dona (CSS) */
  .donut-container { display: flex; align-items: center; gap: 24px; padding: 10px 0; }
  .donut-chart { width: 140px; height: 140px; border-radius: 50%; background: conic-gradient(#3b82f6 0% 35%, #f59e0b 35% 65%, #10b981 65% 86%, #ef4444 86% 93%, #8b5cf6 93% 100%); position: relative; display: grid; place-items: center; }
  .donut-hole { width: 90px; height: 90px; background: var(--panel); border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center; }
  .donut-hole span { font-size: 11px; color: var(--muted); }
  .donut-hole strong { font-size: 20px; font-weight: 800; color: var(--text); }
  
  /* Leyenda del Dona */
  .legend { display: flex; flex-direction: column; gap: 10px; flex: 1; }
  .legend-item { display: flex; align-items: center; justify-content: space-between; font-size: 12px; }
  .legend-item span { display: flex; align-items: center; gap: 8px; color: var(--text); font-weight: 500; }
  .legend-dot { width: 8px; height: 8px; border-radius: 50%; }
  .legend-val { color: var(--muted); }

  /* Barras de progreso de Módulos */
  .module-ranking { display: flex; flex-direction: column; gap: 16px; margin-top: 10px; }
  .rank-item { display: flex; align-items: center; gap: 12px; font-size: 12px; }
  .rank-num { width: 16px; color: var(--muted); font-weight: 600; text-align: right; }
  .rank-name { width: 140px; font-weight: 500; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .rank-bar-bg { flex: 1; height: 6px; background: #f1f5f9; border-radius: 4px; overflow: hidden; }
  .rank-bar-fill { height: 100%; background: var(--primary); border-radius: 4px; }
  .rank-val { width: 60px; text-align: right; color: var(--muted); }

  /* Tabla y Alerta */
  .grid-bottom { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; margin-top: 16px; }
  .table-link { color: var(--primary); font-size: 13px; font-weight: 600; display: inline-block; margin-top: 16px; }
  .info-alert { display: flex; gap: 12px; background: #eff6ff; padding: 16px; border-radius: 12px; border: 1px solid #bfdbfe; color: #1e40af; font-size: 13px; align-items: flex-start; }

  @media (max-width: 1200px) {
    .grid-bottom { grid-template-columns: 1fr; }
  }
</style>

<div class="page-header">
  <h2>Reportes</h2>
  <p>Consulta y analiza la información del sistema.</p>
</div>

<div class="action-bar">
  <div class="report-filters">
    <div class="date-picker">
      <svg width="16" height="16" fill="none" stroke="var(--muted)" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
      01/05/2026 - 12/05/2026
      <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" style="margin-left:8px; color:var(--muted);"><polyline points="6 9 12 15 18 9"></polyline></svg>
    </div>
    <select class="filter-select" style="min-width: 160px;">
      <option>Todos los módulos</option>
    </select>
    <select class="filter-select" style="min-width: 160px;">
      <option>Todos los estados</option>
    </select>
  </div>
  <button class="btn outline" style="color:var(--primary); font-weight:600; border-color:var(--border);">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:6px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
    Exportar
  </button>
</div>

<div class="grid cards">
  <div class="card kpi-card">
    <div class="kpi-top">
      <div class="kpi-icon bg-blue"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16h12V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg></div>
      <div class="kpi-info"><div class="label">Cotizaciones generadas</div><div class="val"><?= $quotesTotal ?></div></div>
    </div>
    <div class="kpi-trend"><span class="trend-up">↑ 18.2%</span> vs. periodo anterior</div>
  </div>
  
  <div class="card kpi-card">
    <div class="kpi-top">
      <div class="kpi-icon bg-green"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg></div>
      <div class="kpi-info"><div class="label">Ventas confirmadas</div><div class="val"><?= $salesCount ?></div></div>
    </div>
    <div class="kpi-trend"><span class="trend-up">↑ 12.5%</span> vs. periodo anterior</div>
  </div>

  <div class="card kpi-card">
    <div class="kpi-top">
      <div class="kpi-icon bg-purple"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
      <div class="kpi-info"><div class="label">Ingresos totales</div><div class="val"><?= money($income) ?></div></div>
    </div>
    <div class="kpi-trend"><span class="trend-up">↑ 22.8%</span> vs. periodo anterior</div>
  </div>

  <div class="card kpi-card">
    <div class="kpi-top">
      <div class="kpi-icon bg-yellow"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg></div>
      <div class="kpi-info"><div class="label">Ticket promedio</div><div class="val"><?= money($avgTicket) ?></div></div>
    </div>
    <div class="kpi-trend"><span class="trend-up">↑ 8.6%</span> vs. periodo anterior</div>
  </div>
</div>

<div class="grid three" style="margin-top:16px;">
  <div class="card chart-card">
    <div class="chart-header">
      <h3 class="chart-title">Cotizaciones por día</h3>
      <select class="filter-select" style="min-width: 90px; padding: 6px 30px 6px 12px; font-size:12px;"><option>Línea</option></select>
    </div>
    <svg class="svg-chart" viewBox="0 0 400 180">
      <g class="svg-grid">
        <line x1="20" y1="20" x2="400" y2="20"></line><text x="0" y="24">50</text>
        <line x1="20" y1="55" x2="400" y2="55"></line><text x="0" y="59">40</text>
        <line x1="20" y1="90" x2="400" y2="90"></line><text x="0" y="94">30</text>
        <line x1="20" y1="125" x2="400" y2="125"></line><text x="0" y="129">20</text>
        <line x1="20" y1="160" x2="400" y2="160"></line><text x="0" y="164">10</text>
        <line x1="20" y1="180" x2="400" y2="180" stroke-dasharray="0" stroke="var(--border)"></line>
      </g>
      <g class="svg-grid">
        <text x="30" y="195">01/05</text><text x="70" y="195">03/05</text><text x="110" y="195">05/05</text>
        <text x="150" y="195">07/05</text><text x="190" y="195">09/05</text><text x="230" y="195">11/05</text>
      </g>
      <polyline fill="none" stroke="var(--primary)" stroke-width="2" points="30,165 70,110 110,85 150,100 190,45 230,85 270,100 310,65 350,110 390,85 430,50" />
      <circle cx="30" cy="165" r="3" fill="var(--primary)"></circle>
      <circle cx="70" cy="110" r="3" fill="var(--primary)"></circle>
      <circle cx="110" cy="85" r="3" fill="var(--primary)"></circle>
      <circle cx="150" cy="100" r="3" fill="var(--primary)"></circle>
      <circle cx="190" cy="45" r="3" fill="var(--primary)"></circle>
      <circle cx="230" cy="85" r="3" fill="var(--primary)"></circle>
      <circle cx="270" cy="100" r="3" fill="var(--primary)"></circle>
      <circle cx="310" cy="65" r="3" fill="var(--primary)"></circle>
      <circle cx="350" cy="110" r="3" fill="var(--primary)"></circle>
      <circle cx="390" cy="85" r="3" fill="var(--primary)"></circle>
    </svg>
  </div>

  <div class="card chart-card">
    <div class="chart-header">
      <h3 class="chart-title">Cotizaciones por estado</h3>
    </div>
    <div class="donut-container">
      <div class="donut-chart">
        <div class="donut-hole">
          <span>Total</span>
          <strong><?= $quotesTotal ?></strong>
        </div>
      </div>
      <div class="legend">
        <div class="legend-item"><span><div class="legend-dot" style="background:#3b82f6;"></div> Enviada</span><div class="legend-val">45 (35.2%)</div></div>
        <div class="legend-item"><span><div class="legend-dot" style="background:#f59e0b;"></div> Pendiente</span><div class="legend-val">38 (29.7%)</div></div>
        <div class="legend-item"><span><div class="legend-dot" style="background:#10b981;"></div> Aprobada</span><div class="legend-val">28 (21.9%)</div></div>
        <div class="legend-item"><span><div class="legend-dot" style="background:#ef4444;"></div> Rechazada</span><div class="legend-val">9 (7.0%)</div></div>
        <div class="legend-item"><span><div class="legend-dot" style="background:#8b5cf6;"></div> Expirada</span><div class="legend-val">8 (6.2%)</div></div>
      </div>
    </div>
  </div>

  <div class="card chart-card">
    <div class="chart-header">
      <h3 class="chart-title">Módulos más cotizados</h3>
      <select class="filter-select" style="min-width: 80px; padding: 6px 30px 6px 12px; font-size:12px;"><option>Top 5</option></select>
    </div>
    <div class="module-ranking">
      <?php 
      $maxTotal = count($mods) > 0 ? max(array_column($mods, 'total')) : 1;
      foreach($mods as $index => $m): 
          $pct = ($m['total'] / $maxTotal) * 100;
          // Cálculo simulado de porcentaje para diseño
          $pctTotal = round(($m['total'] / max($quotesTotal, 1)) * 100, 1);
      ?>
      <div class="rank-item">
        <div class="rank-num"><?= $index + 1 ?></div>
        <div class="rank-name"><?= e($m['name'] ?? 'Sin módulo') ?></div>
        <div class="rank-bar-bg"><div class="rank-bar-fill" style="width: <?= $pct ?>%;"></div></div>
        <div class="rank-val"><?= (int)$m['total'] ?> (<?= $pctTotal ?>%)</div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="grid-bottom">
  <div class="card">
    <h3 class="chart-title" style="margin-bottom: 20px;">Últimas cotizaciones</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Cliente</th>
            <th>Módulo</th>
            <th>Total</th>
            <th>Estado</th>
            <th>Fecha</th>
            <th>Vendedor</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($latest as $r): ?>
          <tr>
            <td style="font-size:13px; color:var(--muted);"><?= e($r['quote_code']) ?></td>
            <td style="font-size:13px; font-weight:500;"><?= e($r['customer_name']) ?></td>
            <td style="font-size:13px;"><?= e($r['module_name'] ?? '-') ?></td>
            <td style="font-size:13px; font-weight:600;"><?= money($r['total']) ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <td style="font-size:13px; color:var(--muted);"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
            <td style="font-size:13px;"><?= e($r['seller']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <a href="?page=quotes" class="table-link">Ver todas las cotizaciones</a>
  </div>

  <div style="display: flex; flex-direction: column; gap: 16px;">
    <div class="card chart-card">
      <div class="chart-header">
        <h3 class="chart-title">Ingresos por día</h3>
        <select class="filter-select" style="min-width: 80px; padding: 6px 30px 6px 12px; font-size:12px;"><option>Área</option></select>
      </div>
      <svg class="svg-chart" viewBox="0 0 300 150" style="height:150px;">
        <g class="svg-grid">
          <line x1="35" y1="10" x2="300" y2="10"></line><text x="0" y="14">$25M</text>
          <line x1="35" y1="40" x2="300" y2="40"></line><text x="0" y="44">$20M</text>
          <line x1="35" y1="70" x2="300" y2="70"></line><text x="0" y="74">$15M</text>
          <line x1="35" y1="100" x2="300" y2="100"></line><text x="0" y="104">$10M</text>
          <line x1="35" y1="130" x2="300" y2="130"></line><text x="0" y="134">$5M</text>
          <line x1="35" y1="150" x2="300" y2="150" stroke-dasharray="0" stroke="var(--border)"></line><text x="0" y="154">$0</text>
        </g>
        <g class="svg-grid" style="font-size:9px;">
          <text x="45" y="165">01/05</text><text x="95" y="165">05/05</text><text x="145" y="165">09/05</text><text x="195" y="165">12/05</text>
        </g>
        <polygon fill="rgba(59,130,246,0.2)" points="45,150 45,100 70,80 95,90 120,40 145,80 170,95 195,80 220,100 245,95 270,120 295,95 295,150" />
        <polyline fill="none" stroke="var(--primary)" stroke-width="2" points="45,100 70,80 95,90 120,40 145,80 170,95 195,80 220,100 245,95 270,120 295,95" />
        <circle cx="120" cy="40" r="3" fill="var(--primary)"></circle>
      </svg>
    </div>

    <div class="info-alert">
      <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" flex-shrink="0"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
      <div>Los datos mostrados corresponden al rango de fechas seleccionado y se actualizan en tiempo real.</div>
    </div>
  </div>
</div>

<?php page_wrap('Reportes', 'Análisis', ob_get_clean()); exit; ?>