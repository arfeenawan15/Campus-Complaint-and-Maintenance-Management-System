import {
  $, STATUSES, api, esc, guard, onSubmit, openComplaint, renderComplaints, renderStatusCards, showMessage, startPage,
} from './common.js?v=2';

const filters = $('#filters');
let status = 'All';
let latestRequest = 0;

// ---------- Complaints ----------

async function loadComplaints() {
  const request = ++latestRequest;
  const params = new URLSearchParams(new FormData(filters));
  params.set('action', 'complaints');
  if (status !== 'All') params.set('status', status);

  const [{ complaints }, { totals }] = await Promise.all([
    api(`admin.php?${params}`),
    api('admin.php?action=summary'),
  ]);
  if (request !== latestRequest) return; // a newer request has already started

  renderStatusCards({
    All: totals.total,
    Pending: totals.pending,
    'In Progress': totals.in_progress,
    Resolved: totals.resolved,
    Rejected: totals.rejected,
  }, status, (value) => {
    status = value;
    guard(loadComplaints);
  });
  renderComplaints(complaints, {
    showStudent: true,
    emptyText: totals.total ? 'No complaints match these filters.' : 'No complaints have been submitted yet.',
    onOpen: (id) => guard(() => openForUpdate(id)),
  });
}

async function loadCategoryFilter() {
  if (filters.category.options.length > 1) return;
  const { categories } = await api('complaints.php?action=categories');
  filters.category.innerHTML = '<option value="">All categories</option>'
    + categories.map((item) => `<option value="${item.id}">${esc(item.name)}</option>`).join('');
}

filters.addEventListener('change', () => guard(loadComplaints));
filters.addEventListener('submit', (event) => event.preventDefault());

// ---------- Update a complaint ----------

async function openForUpdate(id) {
  const panel = await openComplaint(id, (complaint) => `
    <form class="form update">
      <h3>Update complaint</h3>
      <p class="message" role="alert" hidden></p>
      <label>Status
        <select name="status">
          ${STATUSES.map((name) => `<option${name === complaint.status ? ' selected' : ''}>${name}</option>`).join('')}
        </select>
      </label>
      <label>Remarks for the student
        <textarea name="remarks" rows="3" maxlength="500"></textarea>
      </label>
      <button class="button primary">Save update</button>
    </form>`);

  onSubmit($('form', panel), async (data) => {
    const { message } = await api('admin.php?action=update_status', { ...data, id });
    panel.close();
    showMessage($('#page-message'), message);
    await guard(loadComplaints);
  });
}

// ---------- Summary report ----------

const COLUMNS = [
  ['pending', 'Pending'],
  ['in_progress', 'In Progress'],
  ['resolved', 'Resolved'],
  ['rejected', 'Rejected'],
  ['total', 'Total'],
];

function reportTable(heading, rows) {
  const largest = Math.max(1, ...rows.map((row) => row.total));
  return `
    <h2>By ${heading.toLowerCase()}</h2>
    <div class="table-wrap">
      <table class="report-table">
        <thead>
          <tr>
            <th>${heading}</th>
            ${COLUMNS.map(([, label]) => `<th class="number">${label}</th>`).join('')}
            <td class="bar-cell"></td>
          </tr>
        </thead>
        <tbody>
          ${rows.map((row) => `
            <tr>
              <td>${esc(row.name)}</td>
              ${COLUMNS.map(([key]) => `<td class="number">${row[key]}</td>`).join('')}
              <td class="bar-cell" title="${esc(row.name)}: ${row.total} in total">
                <div class="bar" style="width: ${(row.total / largest) * 100}%"></div>
              </td>
            </tr>`).join('')}
        </tbody>
      </table>
    </div>`;
}

async function loadReport() {
  const { totals, by_category: rows } = await api('admin.php?action=summary');
  const rate = totals.total ? `${Math.round((totals.resolved / totals.total) * 100)}%` : 'None yet';
  const figure = (label, value) => `<div><dt>${label}</dt><dd>${value}</dd></div>`;

  $('#report-date').textContent = `Generated ${new Date().toLocaleString('en-GB', { dateStyle: 'long', timeStyle: 'short' })}`;
  $('#report').innerHTML = `
    <dl class="figures">
      ${figure('Total complaints', totals.total)}
      ${figure('Still open', totals.pending + totals.in_progress)}
      ${figure('Resolved', rate)}
    </dl>
    ${reportTable('Category', rows)}`;
}

startPage('admin', (section) => (
  section === 'summary' ? loadReport() : Promise.all([loadComplaints(), loadCategoryFilter()])
));
