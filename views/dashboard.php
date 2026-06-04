<?php
$pdo = db();
$modules = (int)$pdo->query('SELECT COUNT(*) FROM modules')->fetchColumn();
$components = (int)$pdo->query('SELECT COUNT(*) FROM components')->fetchColumn();
$quotes = (int)$pdo->query('SELECT COUNT(*) FROM quotes')->fetchColumn();
$sales = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM quotes WHERE status='Aprobada'")->fetchColumn();
// Asegúrate de incluir la fecha de creación en tu consulta si la tienes, por ej: q.created_at
$recent = $pdo->query('SELECT q.*, m.name AS module_name FROM quotes q LEFT JOIN modules m ON m.id=q.module_id ORDER BY q.id DESC LIMIT 5')->fetchAll();

ob_start(); ?>

<style>
  /* Clases adicionales para igualar el prototipo */
  .kpi-card { display: flex; flex-direction: column; justify-content: space-between; gap: 16px; }
  .kpi-header { display: flex; gap: 16px; align-items: center; }
  .kpi-header .badge { width: 52px; height: 52px; border-radius: 14px; font-size: 24px; flex-shrink: 0; }
  .kpi-details { border-top: 1px solid var(--border); padding-top: 14px; display: flex; justify-content: space-between; font-size: 13px; color: var(--muted); align-items: center; }
  
  .bg-blue { background: #eff6ff; color: #2563eb; }
  .bg-green { background: #f0fdf4; color: #16a34a; }
  .bg-purple { background: #faf5ff; color: #9333ea; }
  .bg-yellow { background: #fffbeb; color: #d97706; }

  /* Gráfico simulado */
  .chart-area { height: 180px; margin: 16px 0; background: repeating-linear-gradient(0deg, transparent, transparent 44px, #f1f5f9 45px); position: relative; }
  .stat-box { display: flex; align-items: center; gap: 16px; border: 1px solid var(--border); border-radius: 14px; padding: 12px 16px; flex: 1; }
  
  /* Accesos rápidos y Actividad */
  .quick-access-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 12px; }
  .quick-btn { display: flex; flex-direction: column; align-items: center; gap: 10px; padding: 16px 8px; border: 1px solid var(--border); border-radius: 14px; text-align: center; font-size: 12px; font-weight: 600; color: var(--text); background: #fff; transition: 0.2s; }
  .quick-btn:hover { border-color: var(--primary); box-shadow: 0 4px 12px rgba(29,78,216,0.08); }
  .quick-btn svg { width: 24px; height: 24px; color: var(--primary); }

  .activity-item { display: flex; gap: 12px; margin-bottom: 16px; align-items: flex-start; }
  .activity-item:last-child { margin-bottom: 0; }
  .activity-icon { width: 32px; height: 32px; border-radius: 50%; display: grid; place-items: center; font-size: 16px; font-weight: bold; flex-shrink: 0; }
</style>

<div class="grid cards">
  <div class="card kpi-card">
    <div class="kpi-header">
      <div class="badge bg-blue">
        <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
      </div>
      <div>
        <div class="muted small">Módulos totales</div>
        <div class="value" style="font-size:26px; font-weight:800;"><?= $modules ?></div>
      </div>
    </div>
    <div class="kpi-details"><a href="?page=modules">Ver detalles</a> <span>&rarr;</span></div>
  </div>

  <div class="card kpi-card">
    <div class="kpi-header">
      <div class="badge bg-green">
        <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="2" ry="2"></rect><rect x="9" y="9" width="6" height="6"></rect><line x1="9" y1="1" x2="9" y2="4"></line><line x1="15" y1="1" x2="15" y2="4"></line><line x1="9" y1="20" x2="9" y2="23"></line><line x1="15" y1="20" x2="15" y2="23"></line><line x1="20" y1="9" x2="23" y2="9"></line><line x1="20" y1="14" x2="23" y2="14"></line><line x1="1" y1="9" x2="4" y2="9"></line><line x1="1" y1="14" x2="4" y2="14"></line></svg>
      </div>
      <div>
        <div class="muted small">Componentes totales</div>
        <div class="value" style="font-size:26px; font-weight:800;"><?= $components ?></div>
      </div>
    </div>
    <div class="kpi-details"><a href="?page=components">Ver detalles</a> <span>&rarr;</span></div>
  </div>

  <div class="card kpi-card">
    <div class="kpi-header">
      <div class="badge bg-purple">
        <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
      </div>
      <div>
        <div class="muted small">Cotizaciones este mes</div>
        <div class="value" style="font-size:26px; font-weight:800;"><?= $quotes ?></div>
      </div>
    </div>
    <div class="kpi-details"><a href="?page=quotes">Ver detalles</a> <span>&rarr;</span></div>
  </div>

  <div class="card kpi-card">
    <div class="kpi-header">
      <div class="badge bg-yellow">
        <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
      </div>
      <div>
        <div class="muted small">Ventas este mes</div>
        <div class="value" style="font-size:26px; font-weight:800;"><?= money($sales) ?></div>
      </div>
    </div>
    <div class="kpi-details"><a href="?page=reports">Ver detalles</a> <span>&rarr;</span></div>
  </div>
</div>

<div class="grid two" style="margin-top:16px; grid-template-columns: 1.1fr 0.9fr;">
  <div class="card">
    <div class="section">
      <h3 style="margin:0; font-size:16px;">Cotizaciones recientes</h3>
      <a class="pill" href="?page=quotes" style="text-decoration:none; background:transparent; color:var(--primary); font-weight:600;">Ver todas</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>ID</th><th>Cliente</th><th>Fecha</th><th>Total</th><th>Estado</th></tr>
        </thead>
        <tbody>
          <?php foreach($recent as $r): ?>
          <tr>
            <td style="font-size:13px;"><?= e($r['quote_code'] ?? 'COT-00000') ?></td>
            <td style="font-size:13px;"><?= e($r['customer_name'] ?? 'Cliente') ?></td>
            <td style="font-size:13px; color:var(--muted);"><?= date('d/m/Y', strtotime($r['created_at'] ?? 'now')) ?></td>
            <td style="font-size:13px; font-weight:600;"><?= money($r['total']) ?></td>
            <td><?= status_badge($r['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="section">
      <h3 style="margin:0; font-size:16px;">Ventas de los últimos 6 meses</h3>
      <select style="padding:4px 10px; border:1px solid var(--border); border-radius:6px; font-size:12px; outline:none;">
        <option>Este año</option>
      </select>
    </div>
    
    <div class="chart-area">
       <svg viewBox="0 0 500 150" style="width:100%; height:100%; overflow:visible;">
          <polygon points="0,150 0,90 80,70 160,40 240,60 320,30 400,50 500,50 500,150" fill="rgba(59,130,246,0.1)"/>
          <polyline fill="none" stroke="var(--primary)" stroke-width="2" points="0,90 80,70 160,40 240,60 320,30 400,50 500,50"/>
          <circle cx="80" cy="70" r="4" fill="var(--primary)"/>
          <circle cx="160" cy="40" r="4" fill="var(--primary)"/>
          <circle cx="240" cy="60" r="4" fill="var(--primary)"/>
          <circle cx="320" cy="30" r="4" fill="var(--primary)"/>
          <circle cx="400" cy="50" r="4" fill="var(--primary)"/>
       </svg>
    </div>
    
    <div style="display:flex; gap:16px;">
      <div class="stat-box">
        <div class="badge bg-green" style="width:40px; height:40px;"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"></polyline><polyline points="16 7 22 7 22 13"></polyline></svg></div>
        <div>
           <div class="muted small">Total ventas año</div>
           <div style="font-size:18px; font-weight:800;"><?= money($sales) ?></div>
        </div>
      </div>
      <div class="stat-box">
        <div class="badge bg-blue" style="width:40px; height:40px; font-size:18px;">%</div>
        <div>
           <div class="muted small">Variación vs año anterior</div>
           <div style="font-size:14px; font-weight:800; color:var(--success);">+18.6%</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="grid two" style="margin-top:16px; grid-template-columns: 1.1fr 0.9fr;">
  <div class="card">
    <div class="section">
      <h3 style="margin:0; font-size:16px;">Accesos rápidos</h3>
    </div>
    <div class="quick-access-grid">
      <a href="?page=modules" class="quick-btn">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
        <span>Nuevo<br>módulo</span>
      </a>
      <a href="?page=components" class="quick-btn">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2" ry="2"></rect><rect x="9" y="9" width="6" height="6"></rect></svg>
        <span>Nuevo<br>componente</span>
      </a>
      <a href="?page=quotes" class="quick-btn">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path></svg>
        <span>Nueva<br>cotización</span>
      </a>
      <a href="?page=users" class="quick-btn">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        <span>Usuarios</span>
      </a>
      <a href="?page=prices" class="quick-btn">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
        <span>Precios</span>
      </a>
      <a href="?page=reports" class="quick-btn">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
        <span>Reportes</span>
      </a>
    </div>
  </div>

  <div class="card">
    <div class="section">
      <h3 style="margin:0; font-size:16px;">Actividad reciente</h3>
      <a class="pill" href="#" style="background:transparent; color:var(--primary); font-weight:600;">Ver todas</a>
    </div>
    
    <div>
      <div class="activity-item">
        <div class="activity-icon bg-green">+</div>
        <div>
          <div style="font-size:13px; font-weight:500;">Se agregó el componente "Memoria RAM 16GB DDR4"</div>
          <div class="muted small" style="font-size:11px;">Administrador • 12/05/2026 10:30 a.m.</div>
        </div>
      </div>
      <div class="activity-item">
        <div class="activity-icon bg-blue"><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16h12V8z"></path></svg></div>
        <div>
          <div style="font-size:13px; font-weight:500;">Se generó la cotización COT-00042 para Juan Pérez</div>
          <div class="muted small" style="font-size:11px;">Vendedor • 12/05/2026 09:15 a.m.</div>
        </div>
      </div>
      <div class="activity-item">
        <div class="activity-icon bg-yellow" style="font-size:16px;">$</div>
        <div>
          <div style="font-size:13px; font-weight:500;">Se actualizó el precio de "Tarjeta Gráfica RTX 3060 12GB"</div>
          <div class="muted small" style="font-size:11px;">Administrador • 11/05/2026 04:45 p.m.</div>
        </div>
      </div>
      <div class="activity-item">
        <div class="activity-icon bg-purple"><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg></div>
        <div>
          <div style="font-size:13px; font-weight:500;">Nuevo usuario registrado: Laura Gómez</div>
          <div class="muted small" style="font-size:11px;">Administrador • 11/05/2026 11:20 a.m.</div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php page_wrap('Dashboard','Resumen general', ob_get_clean()); exit; ?>