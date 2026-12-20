import {
  $, api, esc, guard, onSubmit, openComplaint, renderComplaints, renderStatusCards, showMessage, startPage,
} from './common.js?v=2';

const form = $('#complaint-form');
let complaints = [];
let categories = [];
let status = 'All';

// ---------- My complaints ----------

async function loadComplaints() {
  ({ complaints } = await api('complaints.php?action=mine'));
  $('#welcome-name').textContent = $('#user-name').textContent;
  showComplaints();
}

function showComplaints() {
  const counts = { All: complaints.length };
  complaints.forEach((item) => { counts[item.status] = (counts[item.status] ?? 0) + 1; });

  renderStatusCards(counts, status, (value) => {
    status = value;
    showComplaints();
  });
  renderComplaints(complaints.filter((item) => status === 'All' || item.status === status), {
    emptyText: complaints.length ? 'No complaints with this status.' : 'You have not submitted any complaints yet.',
    onOpen: (id) => guard(() => openComplaint(id)),
  });
}

// ---------- New complaint ----------

async function loadCategories() {
  if (categories.length) return;
  ({ categories } = await api('complaints.php?action=categories'));
  form.category_id.innerHTML = '<option value="">Choose a category</option>'
    + categories.map((item) => `<option value="${item.id}">${esc(item.name)}</option>`).join('');
}

function showCategoryHint() {
  const selected = categories.find((item) => String(item.id) === form.category_id.value);
  $('#category-hint').textContent = selected?.description ?? '';
}

form.category_id.addEventListener('change', showCategoryHint);

onSubmit(form, async (data) => {
  const { ticket_code: code } = await api('complaints.php?action=create', data);
  form.reset();
  showCategoryHint();
  status = 'All';
  // Show the message after the section changes, because changing it clears old messages.
  window.addEventListener('hashchange', () => {
    showMessage($('#page-message'), `Complaint submitted. Your ticket number is ${code}.`);
  }, { once: true });
  location.hash = 'complaints';
});

startPage('student', (section) => (section === 'new' ? loadCategories() : loadComplaints()));
