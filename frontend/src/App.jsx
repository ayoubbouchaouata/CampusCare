import { useCallback, useEffect, useMemo, useState } from 'react'
import './App.css'

const API_URL = (import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api/v1').replace(/\/$/, '')
const statusLabels = {
  pending: 'Nouveau', to_qualify: 'À qualifier', validated: 'Validé', assigned: 'Affecté',
  in_progress: 'En cours', resolved: 'Résolu', closed: 'Clôturé', rejected: 'Rejeté',
}
const priorityLabels = { low: 'Faible', normal: 'Normale', high: 'Haute', urgent: 'Urgente' }
const roleLabels = { user: 'Demandeur', admin: 'Administrateur', technical_agent: 'Agent technique', manager: 'Direction' }

async function api(path, { token, method = 'GET', body, isForm = false } = {}) {
  const headers = { Accept: 'application/json' }
  if (token) headers.Authorization = `Bearer ${token}`
  if (body && !isForm) headers['Content-Type'] = 'application/json'
  const response = await fetch(`${API_URL}${path}`, {
    method, headers, body: body ? (isForm ? body : JSON.stringify(body)) : undefined,
  })
  const payload = response.status === 204 ? null : await response.json().catch(() => ({}))
  if (!response.ok) {
    const validation = payload?.errors ? Object.values(payload.errors).flat().join(' ') : ''
    throw new Error(validation || payload?.message || `Erreur HTTP ${response.status}`)
  }
  return payload
}

function Icon({ name }) {
  const icons = {
    grid: '▦', file: '▤', plus: '+', bell: '♧', users: '♙', settings: '⚙',
    logout: '↪', search: '⌕', arrow: '→', check: '✓', close: '×', menu: '☰',
    wrench: '⚒', chart: '▥', clock: '◷', building: '⌂',
  }
  return <span className="icon" aria-hidden="true">{icons[name] || '•'}</span>
}

function Status({ value }) {
  const cls = ['resolved', 'closed', 'validated'].includes(value) ? 'success'
    : ['rejected'].includes(value) ? 'danger'
      : ['in_progress', 'assigned'].includes(value) ? 'info' : 'warning'
  return <span className={`status status-${cls}`}>{statusLabels[value] || value || '—'}</span>
}

function AuthScreen({ onLogin }) {
  const [mode, setMode] = useState('login')
  const [form, setForm] = useState({ name: '', email: '', password: '', password_confirmation: '' })
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const change = e => setForm({ ...form, [e.target.name]: e.target.value })
  async function submit(e) {
    e.preventDefault(); setBusy(true); setError('')
    try {
      const data = await api(`/auth/${mode}`, { method: 'POST', body: form })
      onLogin(data)
    } catch (err) { setError(err.message) } finally { setBusy(false) }
  }
  return <main className="auth-shell">
    <section className="auth-card">
      <div className="brand-mark">CC</div>
      <p className="eyebrow">CAMPUSCARE · ESPACE CAMPUS</p>
      <h1>{mode === 'login' ? 'Content de vous revoir' : 'Créer votre compte'}</h1>
      <p className="muted">La plateforme de suivi des demandes et interventions du campus.</p>
      {error && <div className="alert alert-error">{error}</div>}
      <form onSubmit={submit} className="stack">
        {mode === 'register' && <label>Nom complet<input name="name" value={form.name} onChange={change} required autoComplete="name" /></label>}
        <label>Adresse e-mail<input type="email" name="email" value={form.email} onChange={change} required autoComplete="email" /></label>
        <label>Mot de passe<input type="password" name="password" value={form.password} onChange={change} required minLength="8" autoComplete={mode === 'login' ? 'current-password' : 'new-password'} /></label>
        {mode === 'register' && <label>Confirmer le mot de passe<input type="password" name="password_confirmation" value={form.password_confirmation} onChange={change} required minLength="8" /></label>}
        <button className="btn btn-primary btn-full" disabled={busy}>{busy ? 'Veuillez patienter…' : mode === 'login' ? 'Se connecter' : 'Créer mon compte'}</button>
      </form>
      <button className="link-button" onClick={() => { setMode(mode === 'login' ? 'register' : 'login'); setError('') }}>
        {mode === 'login' ? 'Pas encore de compte ? Créer un compte' : 'Déjà inscrit ? Se connecter'}
      </button>
      <p className="auth-foot">Accès sécurisé · CampusCare</p>
    </section>
  </main>
}

function App() {
  const [session, setSession] = useState(() => {
    try { return JSON.parse(localStorage.getItem('campuscare_session') || 'null') } catch { return null }
  })
  const [user, setUser] = useState(session?.user || null)
  const [token, setToken] = useState(session?.token || '')
  const [page, setPage] = useState('dashboard')
  const [signalements, setSignalements] = useState([])
  const [summary, setSummary] = useState(null)
  const [categories, setCategories] = useState([])
  const [services, setServices] = useState([])
  const [agents, setAgents] = useState([])
  const [assignments, setAssignments] = useState([])
  const [notifications, setNotifications] = useState([])
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [query, setQuery] = useState('')
  const [filter, setFilter] = useState('all')
  const [selected, setSelected] = useState(null)
  const [showCreate, setShowCreate] = useState(false)
  const [mobileNav, setMobileNav] = useState(false)

  const role = user?.role?.slug || 'user'
  const isAdmin = ['admin', 'manager'].includes(role)
  const isAgent = role === 'technical_agent'

  const saveSession = data => {
    const next = { token: data.token, user: data.user }
    localStorage.setItem('campuscare_session', JSON.stringify(next))
    setSession(next); setToken(next.token); setUser(next.user); setPage('dashboard')
  }
  const logout = async () => {
    try { await api('/auth/logout', { token, method: 'POST' }) } catch { /* local logout still works */ }
    localStorage.removeItem('campuscare_session'); setSession(null); setToken(''); setUser(null)
  }

  const loadData = useCallback(async () => {
    if (!token) return
    setLoading(true); setError('')
    try {
      const [me, cats, svcs, list, notifs] = await Promise.all([
        api('/auth/me', { token }), api('/categories', { token }), api('/services', { token }),
        api('/signalements', { token }), api('/notifications', { token }),
      ])
      setUser(me); setCategories(cats); setServices(svcs); setSignalements(list.data || [])
      setNotifications(notifs.data || [])
      if (['admin', 'manager'].includes(me.role?.slug)) {
        const stats = await api('/dashboard/summary', { token }); setSummary(stats)
      } else if (me.role?.slug === 'technical_agent') {
        const assigned = await api('/agent/assignments', { token }); setAssignments(assigned.data || [])
      }
      if (me.role?.slug === 'admin') {
        const team = await api('/admin/agents', { token }); setAgents(team.data || team)
      }
    } catch (err) {
      setError(err.message)
      if (/Unauthenticated|401/.test(err.message)) logout()
    } finally { setLoading(false) }
  }, [token])

  useEffect(() => { loadData() }, [loadData])
  useEffect(() => {
    if (!notice) return
    const timer = window.setTimeout(() => setNotice(''), 3500)
    return () => window.clearTimeout(timer)
  }, [notice])

  const visibleReports = useMemo(() => signalements.filter(item => {
    const matchesText = `${item.reference} ${item.title} ${item.location || ''}`.toLowerCase().includes(query.toLowerCase())
    return matchesText && (filter === 'all' || item.status === filter)
  }), [signalements, query, filter])

  async function openDetail(item) {
    try {
      const detail = await api(`/signalements/${item.id}`, { token })
      setSelected(detail)
    } catch (err) { setError(err.message) }
  }
  async function createReport(form) {
    const data = new FormData()
    Object.entries(form).forEach(([key, value]) => {
      if (key === 'photos') [...value].forEach(file => data.append('photos[]', file))
      else if (value !== '') data.append(key, value)
    })
    await api('/signalements', { token, method: 'POST', body: data, isForm: true })
    setShowCreate(false); setNotice('Votre signalement a été envoyé.'); await loadData()
  }
  async function qualify(item, status, priority, comment) {
    await api(`/admin/signalements/${item.id}/qualification`, { token, method: 'PATCH', body: { status, priority, comment } })
    setNotice('Signalement mis à jour.'); setSelected(null); await loadData()
  }
  async function assign(item, serviceId, agentId, notes) {
    await api(`/admin/signalements/${item.id}/assign`, { token, method: 'POST', body: { service_id: serviceId || null, agent_id: agentId || null, notes } })
    setNotice('Signalement affecté.'); setSelected(null); await loadData()
  }
  async function closeReport(item) {
    await api(`/signalements/${item.id}/close`, { token, method: 'PATCH' })
    setNotice('Signalement clôturé.'); setSelected(null); await loadData()
  }
  async function saveIntervention(item, data) {
    await api(`/agent/signalements/${item.id}/interventions`, { token, method: 'POST', body: data })
    setNotice('Intervention enregistrée.'); setSelected(null); await loadData()
  }
  async function markRead(item) {
    try { await api(`/notifications/${item.id}/read`, { token, method: 'PATCH' }); await loadData() } catch (err) { setError(err.message) }
  }

  if (!token) return <AuthScreen onLogin={saveSession} />

  const nav = [
    { id: 'dashboard', label: 'Vue générale', icon: 'grid' },
    { id: 'reports', label: 'Signalements', icon: 'file' },
    ...(isAgent ? [{ id: 'assignments', label: 'Mes interventions', icon: 'wrench' }] : []),
    ...(isAdmin ? [{ id: 'analytics', label: 'Statistiques', icon: 'chart' }, ...(role === 'admin' ? [{ id: 'references', label: 'Catégories & services', icon: 'settings' }] : [])] : []),
    { id: 'notifications', label: 'Notifications', icon: 'bell', count: notifications.filter(n => !n.read_at).length },
  ]

  return <div className="app-shell">
    <aside className={`sidebar ${mobileNav ? 'sidebar-open' : ''}`}>
      <div className="sidebar-brand"><div className="brand-mark">CC</div><div><strong>CampusCare</strong><small>Gestion du campus</small></div></div>
      <div className="workspace-label">ESPACE DE TRAVAIL</div>
      <nav>{nav.map(item => <button key={item.id} className={`nav-item ${page === item.id ? 'active' : ''}`} onClick={() => { setPage(item.id); setMobileNav(false) }}><Icon name={item.icon}/><span>{item.label}</span>{item.count > 0 && <b className="nav-count">{item.count}</b>}</button>)}</nav>
      <div className="sidebar-bottom"><div className="profile-mini"><div className="avatar">{user?.name?.slice(0,1)?.toUpperCase() || 'U'}</div><div className="profile-copy"><strong>{user?.name}</strong><small>{roleLabels[role] || role}</small></div></div><button className="nav-item logout" onClick={logout}><Icon name="logout"/>Déconnexion</button></div>
    </aside>
    <main className="main-area">
      <header className="topbar"><button className="mobile-menu" onClick={() => setMobileNav(!mobileNav)}><Icon name="menu"/></button><div><span className="breadcrumb">CampusCare</span><span className="crumb-sep">/</span><strong>{nav.find(n => n.id === page)?.label || 'Détails'}</strong></div><div className="top-actions"><span className="top-date">{new Intl.DateTimeFormat('fr-FR',{dateStyle:'medium'}).format(new Date())}</span><button className="icon-button" title="Actualiser" onClick={loadData}>↻</button><div className="avatar avatar-small">{user?.name?.slice(0,1)?.toUpperCase() || 'U'}</div></div></header>
      <div className="content">
        {error && <div className="alert alert-error">{error}<button onClick={() => setError('')}>×</button></div>}
        {notice && <div className="alert alert-success">{notice}</div>}
        {loading && <div className="loading-line">Actualisation des données…</div>}
        {page === 'dashboard' && <Dashboard user={user} role={role} summary={summary} reports={signalements} assignments={assignments} onNavigate={setPage} onCreate={() => setShowCreate(true)} />}
        {page === 'reports' && <Reports reports={visibleReports} query={query} setQuery={setQuery} filter={filter} setFilter={setFilter} onCreate={() => setShowCreate(true)} onSelect={openDetail} />}
        {page === 'analytics' && <Analytics summary={summary} />}
        {page === 'references' && <ReferenceManager token={token} categories={categories} services={services} onSaved={async () => { setNotice('Référentiel mis à jour.'); await loadData() }} />}
        {page === 'assignments' && <Assignments assignments={assignments} onSelect={openDetail} />}
        {page === 'notifications' && <Notifications items={notifications} onRead={markRead} />}
      </div>
    </main>
    {showCreate && <CreateModal categories={categories} onClose={() => setShowCreate(false)} onSubmit={createReport}/>}
    {selected && <DetailModal item={selected} role={role} services={services} agents={agents} onClose={() => setSelected(null)} onQualify={qualify} onAssign={assign} onIntervention={saveIntervention} onCloseReport={closeReport} />}
  </div>
}

function Dashboard({ user, role, summary, reports, assignments, onNavigate, onCreate }) {
  const stats = role === 'admin' || role === 'manager'
    ? [{ label: 'Total signalements', value: summary?.total ?? '—', icon: '▤' }, { label: 'À qualifier', value: summary?.by_status?.pending || summary?.by_status?.to_qualify || 0, icon: '◷' }, { label: 'En cours', value: summary?.by_status?.in_progress || 0, icon: '↗' }, { label: 'Résolus', value: summary?.by_status?.resolved || 0, icon: '✓' }]
    : role === 'technical_agent'
      ? [{ label: 'Mes demandes affectées', value: assignments.length, icon: '▤' }, { label: 'En cours', value: assignments.filter(a => a.signalement?.status === 'in_progress').length, icon: '◷' }]
      : [{ label: 'Mes signalements', value: reports.length, icon: '▤' }, { label: 'En cours', value: reports.filter(r => ['assigned','in_progress'].includes(r.status)).length, icon: '◷' }, { label: 'Résolus', value: reports.filter(r => ['resolved','closed'].includes(r.status)).length, icon: '✓' }]
  const recent = [...reports].slice(0, 5)
  return <>
    <div className="page-heading"><div><p className="eyebrow">TABLEAU DE BORD</p><h1>Bonjour {user?.name?.split(' ')[0] || ''} 👋</h1><p className="muted">Voici un aperçu de l’activité de votre espace CampusCare.</p></div>{role === 'user' && <button className="btn btn-primary" onClick={onCreate}><Icon name="plus"/> Nouveau signalement</button>}</div>
    <div className="stat-grid">{stats.map((s,i) => <article className="stat-card" key={s.label}><div className={`stat-icon stat-icon-${i}`}>{s.icon}</div><div><p>{s.label}</p><strong>{s.value}</strong></div></article>)}</div>
    <section className="panel"><div className="panel-heading"><div><h2>{role === 'technical_agent' ? 'Mes interventions' : 'Signalements récents'}</h2><p className="muted">Suivez les dernières demandes et leur état.</p></div><button className="text-action" onClick={() => onNavigate(role === 'technical_agent' ? 'assignments' : 'reports')}>Tout afficher <Icon name="arrow"/></button></div>
      {recent.length ? <ReportTable reports={recent}/> : <Empty title="Aucun signalement pour le moment" text="Les demandes apparaîtront ici dès leur création."/>}
    </section>
    {role === 'admin' && <section className="panel quick-panel"><div><span className="quick-icon"><Icon name="users"/></span><h2>Administration</h2><p className="muted">Qualifiez les demandes, définissez leur priorité et affectez-les aux services.</p></div><button className="btn btn-secondary" onClick={() => onNavigate('reports')}>Gérer les signalements</button></section>}
  </>
}

function Reports({ reports, query, setQuery, filter, setFilter, onCreate, onSelect }) {
  return <>
    <div className="page-heading"><div><p className="eyebrow">SUIVI & TRAITEMENT</p><h1>Signalements</h1><p className="muted">Consultez et suivez les demandes du campus.</p></div><button className="btn btn-primary" onClick={onCreate}><Icon name="plus"/> Nouveau signalement</button></div>
    <section className="panel"><div className="toolbar"><div className="search-box"><Icon name="search"/><input placeholder="Rechercher une demande…" value={query} onChange={e => setQuery(e.target.value)}/></div><select value={filter} onChange={e => setFilter(e.target.value)}><option value="all">Tous les statuts</option>{Object.entries(statusLabels).map(([k,v]) => <option key={k} value={k}>{v}</option>)}</select></div>
      {reports.length ? <ReportTable reports={reports} onSelect={onSelect}/> : <Empty title="Aucun résultat" text="Essayez de modifier les filtres ou créez un signalement."/>}
    </section>
  </>
}

function ReportTable({ reports, onSelect }) {
  return <div className="table-wrap"><table><thead><tr><th>Référence</th><th>Signalement</th><th>Catégorie</th><th>Priorité</th><th>Statut</th><th>Date</th><th></th></tr></thead><tbody>{reports.map(r => <tr key={r.id} onClick={() => onSelect?.(r)} className={onSelect ? 'clickable-row' : ''}><td className="ref-cell">{r.reference}</td><td><strong>{r.title}</strong><small>{r.location || 'Lieu non précisé'}</small></td><td>{r.category?.name || '—'}</td><td><span className={`priority priority-${r.priority}`}>{priorityLabels[r.priority] || r.priority}</span></td><td><Status value={r.status}/></td><td>{r.created_at ? new Date(r.created_at).toLocaleDateString('fr-FR') : '—'}</td><td>›</td></tr>)}</tbody></table></div>
}

function Analytics({ summary }) {
  const entries = Object.entries(summary?.by_status || {})
  const max = Math.max(1, ...entries.map(([,v]) => Number(v)))
  return <><div className="page-heading"><div><p className="eyebrow">PILOTAGE</p><h1>Statistiques</h1><p className="muted">Indicateurs globaux des signalements CampusCare.</p></div></div><div className="stat-grid"><article className="stat-card"><div className="stat-icon">▤</div><div><p>Total signalements</p><strong>{summary?.total ?? 0}</strong></div></article>{Object.entries(priorityLabels).map(([key,label]) => <article className="stat-card" key={key}><div className="stat-icon">◈</div><div><p>Priorité {label.toLowerCase()}</p><strong>{summary?.by_priority?.[key] || 0}</strong></div></article>)}</div><section className="panel"><h2>Répartition par statut</h2><div className="bars">{entries.map(([key,value]) => <div className="bar-row" key={key}><span>{statusLabels[key] || key}</span><div className="bar-track"><div className="bar-fill" style={{width:`${Number(value)/max*100}%`}}/></div><b>{value}</b></div>)}</div></section><section className="panel"><h2>Catégories les plus signalées</h2>{summary?.by_category?.length ? summary.by_category.map(c => <div className="category-row" key={c.name}><span>{c.name}</span><strong>{c.total}</strong></div>) : <Empty title="Pas encore de statistiques" text="Les données apparaîtront avec les premiers signalements."/>}</section></>
}

function Assignments({ assignments, onSelect }) {
  return <><div className="page-heading"><div><p className="eyebrow">ESPACE TECHNIQUE</p><h1>Mes interventions</h1><p className="muted">Demandes qui vous ont été affectées.</p></div></div><section className="panel">{assignments.length ? <div className="assignment-list">{assignments.map(a => <button className="assignment-card" key={a.id} onClick={() => onSelect(a.signalement)}><div className="assignment-symbol">⚒</div><div className="assignment-copy"><strong>{a.signalement?.title || 'Signalement'}</strong><small>{a.signalement?.reference} · {a.service?.name || 'Service non précisé'}</small></div><Status value={a.signalement?.status}/><span>›</span></button>)}</div> : <Empty title="Aucune affectation" text="Les demandes qui vous seront affectées apparaîtront ici."/>}</section></>
}

function Notifications({ items, onRead }) {
  return <><div className="page-heading"><div><p className="eyebrow">CENTRE DE MESSAGES</p><h1>Notifications</h1><p className="muted">Restez informé de l’évolution de vos demandes.</p></div></div><section className="panel">{items.length ? items.map(n => <div className={`notification ${n.read_at ? '' : 'unread'}`} key={n.id}><div className="notification-dot"/><div><strong>{n.title}</strong><p>{n.message}</p><small>{new Date(n.created_at).toLocaleString('fr-FR')}</small></div>{!n.read_at && <button className="text-action" onClick={() => onRead(n)}>Marquer comme lu</button>}</div>) : <Empty title="Tout est calme" text="Vous n’avez aucune notification."/>}</section></>
}

function CreateModal({ categories, onClose, onSubmit }) {
  const [form, setForm] = useState({ title: '', category_id: '', description: '', location: '', photos: [] })
  const [busy, setBusy] = useState(false); const [error, setError] = useState('')
  const change = e => setForm({ ...form, [e.target.name]: e.target.name === 'photos' ? e.target.files : e.target.value })
  async function submit(e) { e.preventDefault(); setBusy(true); setError(''); try { await onSubmit(form) } catch (err) { setError(err.message) } finally { setBusy(false) } }
  return <div className="modal-backdrop" onMouseDown={e => e.target === e.currentTarget && onClose()}><section className="modal"><div className="modal-heading"><div><p className="eyebrow">NOUVELLE DEMANDE</p><h2>Créer un signalement</h2></div><button className="icon-button" onClick={onClose}>×</button></div><p className="muted">Décrivez le problème rencontré sur le campus.</p>{error && <div className="alert alert-error">{error}</div>}<form className="stack" onSubmit={submit}><label>Titre<input name="title" value={form.title} onChange={change} required maxLength="180" placeholder="Ex. : Éclairage en panne"/></label><label>Catégorie<select name="category_id" value={form.category_id} onChange={change} required><option value="">Sélectionner une catégorie</option>{categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}</select></label><label>Localisation<input name="location" value={form.location} onChange={change} placeholder="Bâtiment, étage, salle…"/></label><label>Description<textarea name="description" value={form.description} onChange={change} required rows="4" placeholder="Décrivez le problème avec le plus de détails possible."/></label><label>Photos (max. 5, 5 Mo chacune)<input type="file" name="photos" accept="image/*" multiple onChange={change}/></label><div className="modal-actions"><button type="button" className="btn btn-secondary" onClick={onClose}>Annuler</button><button className="btn btn-primary" disabled={busy}>{busy ? 'Envoi…' : 'Envoyer le signalement'}</button></div></form></section></div>
}

function DetailModal({ item, role, services, agents, onClose, onQualify, onAssign, onIntervention, onCloseReport }) {
  const [priority, setPriority] = useState(item.priority || 'normal')
  const [status, setStatus] = useState(['pending','to_qualify'].includes(item.status) ? 'validated' : item.status)
  const [serviceId, setServiceId] = useState(item.service_id || '')
  const [agentId, setAgentId] = useState('')
  const [comment, setComment] = useState('')
  const [notes, setNotes] = useState('')
  const [diagnosis, setDiagnosis] = useState('')
  const [description, setDescription] = useState('')
  const [actionTaken, setActionTaken] = useState('')
  const [interventionStatus, setInterventionStatus] = useState('in_progress')
  const [busy, setBusy] = useState(false); const [error, setError] = useState('')
  async function run(action) { setBusy(true); setError(''); try { await action() } catch (err) { setError(err.message) } finally { setBusy(false) } }
  return <div className="modal-backdrop" onMouseDown={e => e.target === e.currentTarget && onClose()}><section className="modal"><div className="modal-heading"><div><p className="eyebrow">{item.reference}</p><h2>{item.title}</h2></div><button className="icon-button" onClick={onClose}>×</button></div><div className="detail-meta"><Status value={item.status}/><span className={`priority priority-${item.priority}`}>{priorityLabels[item.priority]}</span><span>{item.category?.name}</span></div><p className="detail-description">{item.description}</p><p className="muted">Localisation : {item.location || 'Non précisée'}</p>
    {item.status_histories?.length > 0 && <div className="history-block"><h3>Historique du traitement</h3>{item.status_histories.map(entry => <div className="history-item" key={entry.id}><span className="history-point"/><div><strong>{statusLabels[entry.new_status] || entry.new_status}</strong><small>{entry.created_at ? new Date(entry.created_at).toLocaleString('fr-FR') : ''}{entry.actor?.name ? ` · ${entry.actor.name}` : ''}</small>{entry.comment && <p>{entry.comment}</p>}</div></div>)}</div>}
    {item.attachments?.length > 0 && <div className="history-block"><h3>Pièces jointes</h3>{item.attachments.map(file => <p className="muted" key={file.id}>📎 {file.original_name}</p>)}</div>}
    {error && <div className="alert alert-error">{error}</div>}
    {role === 'admin' && <><div className="section-rule"/><h3>Qualification</h3><div className="form-grid"><label>Statut<select value={status} onChange={e => setStatus(e.target.value)}><option value="to_qualify">À qualifier</option><option value="validated">Validé</option><option value="rejected">Rejeté</option></select></label><label>Priorité<select value={priority} onChange={e => setPriority(e.target.value)}>{Object.entries(priorityLabels).map(([k,v]) => <option key={k} value={k}>{v}</option>)}</select></label></div><label>Commentaire<textarea rows="2" value={comment} onChange={e => setComment(e.target.value)}/></label><button className="btn btn-secondary" disabled={busy} onClick={() => run(() => onQualify(item,status,priority,comment))}>Enregistrer la qualification</button><div className="section-rule"/><h3>Affectation</h3><div className="form-grid"><label>Service<select value={serviceId} onChange={e => setServiceId(e.target.value)}><option value="">Choisir un service</option>{services.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}</select></label><label>Agent<select value={agentId} onChange={e => setAgentId(e.target.value)}><option value="">Choisir un agent (facultatif)</option>{agents.map(a => <option key={a.id} value={a.id}>{a.name}</option>)}</select></label></div><label>Notes<textarea rows="2" value={notes} onChange={e => setNotes(e.target.value)}/></label><button className="btn btn-primary" disabled={busy || (!serviceId && !agentId)} onClick={() => run(() => onAssign(item,serviceId,agentId,notes))}>Affecter le signalement</button></>}
    {role === 'user' && item.status === 'resolved' && <div className="section-rule"><p className="muted">Le problème est-il bien résolu ? Vous pouvez confirmer la clôture de la demande.</p><button className="btn btn-primary" onClick={() => run(() => onCloseReport(item))} disabled={busy}>Confirmer la clôture</button></div>}
    {role === 'technical_agent' && <><div className="section-rule"/><h3>Enregistrer une intervention</h3><div className="stack"><label>Diagnostic<textarea rows="2" value={diagnosis} onChange={e => setDiagnosis(e.target.value)}/></label><label>Compte rendu de l’intervention<textarea rows="3" required value={description} onChange={e => setDescription(e.target.value)} placeholder="Décrivez le travail réalisé…"/></label><label>Action effectuée<textarea rows="2" value={actionTaken} onChange={e => setActionTaken(e.target.value)}/></label><label>État<select value={interventionStatus} onChange={e => setInterventionStatus(e.target.value)}><option value="started">Démarrée</option><option value="in_progress">En cours</option><option value="blocked">Bloquée</option><option value="completed">Terminée</option></select></label><button className="btn btn-primary" disabled={busy || !description.trim()} onClick={() => run(() => onIntervention(item,{diagnosis,description,action_taken:actionTaken,status:interventionStatus}))}>Enregistrer l’intervention</button></div></>}
    <div className="modal-actions"><button className="btn btn-secondary" onClick={onClose}>Fermer</button></div>
  </section></div>
}


function ReferenceManager({ token, categories, services, onSaved }) {
  const [categoryName, setCategoryName] = useState('')
  const [serviceName, setServiceName] = useState('')
  const [serviceCode, setServiceCode] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  async function submitCategory(e) {
    e.preventDefault(); setBusy(true); setError('')
    try { await api('/admin/categories', { token, method: 'POST', body: { name: categoryName } }); setCategoryName(''); await onSaved() }
    catch (err) { setError(err.message) } finally { setBusy(false) }
  }
  async function submitService(e) {
    e.preventDefault(); setBusy(true); setError('')
    try { await api('/admin/services', { token, method: 'POST', body: { name: serviceName, code: serviceCode || null } }); setServiceName(''); setServiceCode(''); await onSaved() }
    catch (err) { setError(err.message) } finally { setBusy(false) }
  }
  return <><div className="page-heading"><div><p className="eyebrow">ADMINISTRATION</p><h1>Catégories & services</h1><p className="muted">Gérez les référentiels utilisés lors de la création et de l’affectation des demandes.</p></div></div>{error && <div className="alert alert-error">{error}</div>}<div className="reference-grid"><section className="panel"><h2>Catégories ({categories.length})</h2><form className="inline-form" onSubmit={submitCategory}><input value={categoryName} onChange={e => setCategoryName(e.target.value)} placeholder="Nom de la catégorie" required/><button className="btn btn-primary" disabled={busy}>Ajouter</button></form>{categories.map(c => <div className="category-row" key={c.id}><span>{c.name}</span><small>{c.description || '—'}</small></div>)}</section><section className="panel"><h2>Services ({services.length})</h2><form className="stack" onSubmit={submitService}><label>Nom du service<input value={serviceName} onChange={e => setServiceName(e.target.value)} required placeholder="Ex. : Service informatique"/></label><label>Code (facultatif)<input value={serviceCode} onChange={e => setServiceCode(e.target.value)} placeholder="Ex. : INFO"/></label><button className="btn btn-primary" disabled={busy}>Ajouter le service</button></form>{services.map(s => <div className="category-row" key={s.id}><span>{s.name}</span><small>{s.code || '—'}</small></div>)}</section></div></>
}

function Empty({ title, text }) { return <div className="empty-state"><div className="empty-icon">▤</div><strong>{title}</strong><p>{text}</p></div> }

export default App
