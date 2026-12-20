import { $, api, homePage, onSubmit } from './common.js?v=2';

const loginForm = $('#login-form');
const registerForm = $('#register-form');

function showForm() {
  const registering = location.hash === '#register';
  loginForm.hidden = registering;
  registerForm.hidden = !registering;
}

// Only students can create an account, so the link is hidden for admins.
loginForm.addEventListener('change', () => {
  $('#register-link').hidden = loginForm.role.value === 'admin';
});

async function submit(action, data) {
  const { user } = await api(`auth.php?action=${action}`, data);
  location.replace(homePage(user));
}

onSubmit(loginForm, (data) => submit('login', data));
onSubmit(registerForm, (data) => submit('register', data));
window.addEventListener('hashchange', showForm);
showForm();

// Skip this page when already signed in.
api('auth.php?action=me').then(({ user }) => location.replace(homePage(user)), () => {});
