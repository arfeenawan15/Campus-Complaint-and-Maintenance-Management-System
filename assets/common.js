// Shared by all pages: API calls, formatting, navigation and the complaint panel.

export const STATUSES = ['Pending', 'In Progress', 'Resolved', 'Rejected'];
export const $ = (selector, parent = document) => parent.querySelector(selector);

// ---------- API ----------

/** Calls api/<path>. Sends a POST when data is given. Throws an Error with a readable message. */
export async function api(path, data) {
  const options = data && {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  };
  const response = await fetch(`api/${path}`, options).catch(() => {
    throw new Error('Cannot reach the server. Check that Apache is running.');
  });
  const result = await response.json().catch(() => {
    throw new Error('The server sent an unexpected reply.');
  });
  if (!response.ok) {
    throw Object.assign(new Error(result.error), { status: response.status });
  }
  return result;
}

// ---------- Formatting ----------

/** Makes text safe to place inside HTML. */
export function esc(value) {
  const entities = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
  return String(value ?? '').replace(/[&<>"']/g, (char) => entities[char]);
}

export function formatDate(value, withTime = false) {
  const options = { day: 'numeric', month: 'short', year: 'numeric' };
  if (withTime) Object.assign(options, { hour: 'numeric', minute: '2-digit' });
  return new Date(value.replace(' ', 'T')).toLocaleString('en-GB', options);
}

export function statusLabel(status) {
  return `<span class="status" data-status="${esc(status)}">${esc(status)}</span>`;
}

// ---------- Messages and forms ----------

export function showMessage(element, text, isError = false) {
  element.textContent = text;
  element.classList.toggle('error', isError);
  element.hidden = !text;
}

/** Runs an async handler on submit, blocks double clicks and shows errors inside the form. */
export function onSubmit(form, handler) {
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = $('button', form);
    const message = $('.message', form);
    showMessage(message, '');
    button.disabled = true;
    try {
      await handler(Object.fromEntries(new FormData(form)));
    } catch (error) {
      showMessage(message, error.message, true);
    } finally {
      button.disabled = false;
    }
  });
}

/** Runs an async action and shows any error at the top of the page. */
export async function guard(action) {
  try {
    await action();
  } catch (error) {
    if (error.status === 401) location.replace('index.html');
    showMessage($('#page-message'), error.message, true);
  }
}

// ---------- Page set-up ----------

export const homePage = (user) => (user.role === 'admin' ? 'admin.html' : 'student.html');

/** Checks the session, fills in the sidebar and switches sections when the #hash changes. */
export async function startPage(role, onSection) {
  let user = null;
  try {
    ({ user } = await api('auth.php?action=me'));
  } catch (error) {
    if (error.status !== 401) {
      document.body.hidden = false;
      showMessage($('#page-message'), error.message, true);
      return;
    }
  }
  if (user?.role !== role) {
    location.replace(user ? homePage(user) : 'index.html');
    return;
  }

  $('#user-name').textContent = user.name;
  $('#user-detail').textContent = user.role === 'admin' ? 'Administrator' : user.reg_no;
  $('#logout').addEventListener('click', () => guard(async () => {
    await api('auth.php?action=logout', {});
    location.replace('index.html');
  }));

  const sections = [...document.querySelectorAll('main > section')];
  const showSection = () => {
    const current = sections.find((section) => `#${section.id}` === location.hash) ?? sections[0];
    sections.forEach((section) => { section.hidden = section !== current; });
    document.querySelectorAll('nav a').forEach((link) => {
      link.ariaCurrent = link.hash === `#${current.id}` ? 'page' : null;
    });
    window.scrollTo(0, 0);
    guard(() => onSection(current.id));
  };
  window.addEventListener('hashchange', () => {
    showMessage($('#page-message'), '');
    showSection();
  });

  document.body.hidden = false;
  showSection();
}

// ---------- Complaint list ----------

/** Draws the status cards, which also filter the list. counts looks like { All: 5, Pending: 2, ... }. */
export function renderStatusCards(counts, selected, onSelect) {
  const cards = $('#status-cards');
  cards.innerHTML = ['All', ...STATUSES].map((status) => `
    <button type="button" aria-pressed="${status === selected}" data-value="${status}">
      <strong>${counts[status] ?? 0}</strong>
      ${status === 'All' ? 'All complaints' : statusLabel(status)}
    </button>`).join('');
  cards.onclick = (event) => {
    const value = event.target.closest('button')?.dataset.value;
    if (value) onSelect(value);
  };
}

/** Draws the complaints table. Clicking anywhere on a row opens that complaint. */
export function renderComplaints(complaints, { showStudent = false, emptyText, onOpen }) {
  const list = $('#complaint-list');
  if (!complaints.length) {
    list.innerHTML = `<p class="empty">${esc(emptyText)}</p>`;
    return;
  }
  list.innerHTML = `
    <div class="table-wrap">
      <table class="complaints">
        <thead>
          <tr>
            <th>Complaint</th>
            ${showStudent ? '<th>Student</th>' : ''}
            <th>Category</th>
            <th>Status</th>
            <th>Submitted</th>
          </tr>
        </thead>
        <tbody>
          ${complaints.map((item) => `
            <tr data-id="${item.id}">
              <td>
                <button class="link">${esc(item.title)}</button>
                <small>${esc(item.ticket_code)} · ${esc(item.location)}</small>
              </td>
              ${showStudent ? `<td>${esc(item.student_name)}<small>${esc(item.reg_no)}</small></td>` : ''}
              <td>${esc(item.category_name)}</td>
              <td>${statusLabel(item.status)}</td>
              <td class="nowrap">${formatDate(item.created_at)}</td>
            </tr>`).join('')}
        </tbody>
      </table>
    </div>`;
  $('tbody', list).onclick = (event) => onOpen(event.target.closest('tr').dataset.id);
}

// ---------- Complaint panel ----------

const panel = $('#detail');

// A click on the dialog element itself, not its content, is a click on the backdrop.
panel?.addEventListener('click', (event) => {
  if (event.target === panel || event.target.closest('.close')) panel.close();
});

/** Opens the side panel with a complaint's details. extraHtml adds a block below them. */
export async function openComplaint(id, extraHtml = () => '') {
  const { complaint } = await api(`complaints.php?action=detail&id=${id}`);
  const fact = (label, value) => `<div><dt>${label}</dt><dd>${value}</dd></div>`;

  panel.innerHTML = `
    <article>
      <header>
        <div>
          <p class="muted">${esc(complaint.ticket_code)}</p>
          <h2 id="detail-title">${esc(complaint.title)}</h2>
        </div>
        <button class="button close">Close</button>
      </header>
      <dl class="facts">
        ${fact('Status', statusLabel(complaint.status))}
        ${fact('Category', esc(complaint.category_name))}
        ${fact('Location', esc(complaint.location))}
        ${fact('Submitted', formatDate(complaint.created_at, true))}
        ${fact('Student', `${esc(complaint.student_name)}<small>${esc(complaint.reg_no)}</small>`)}
      </dl>
      <h3>Description</h3>
      <p class="description">${esc(complaint.description)}</p>
      <h3>Remarks from the admin</h3>
      <p class="description">${esc(complaint.admin_remarks || 'No remarks yet.')}</p>
      ${extraHtml(complaint)}
    </article>`;
  if (!panel.open) panel.showModal();
  return panel;
}
