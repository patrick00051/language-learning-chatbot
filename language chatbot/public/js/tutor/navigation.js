function mountTutorNavigation(page) {
  if (document.getElementById('side')) return;
  if (page === 'Profile') {
    // Keep the shared profile unchanged for other roles.
    for (const file of ['global', 'tutor/tutorBase']) {
      const link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = '../css/' + file + '.css';
      document.head.append(link);
    }
    document.querySelector('header').hidden = true;
    document.querySelector('footer').hidden = true;
  }
  document.body.classList.add('app', 'tutor-shell');
  const side = document.createElement('aside');
  side.id = 'side';
  side.innerHTML = '<h2>LinguaChat</h2>';
  const pages = {
    Dashboard: '../tutor/index.html',
    Students: '../tutor/studentsList.html',
    Resources: '../tutor/resources.html',
    Forum: '../tutor/forum.html',
    Analytics: '../tutor/tutor-analytics.html',
    Profile: '../frontend/Profile.html'
  };
  for (const [label, href] of Object.entries(pages)) {
    if (label === 'Analytics' && document.body.hasAttribute('data-preview')) continue;
    const link = document.createElement('a');
    link.href = href;
    link.textContent = label;
    if (page === label) {
      link.className = 'on';
      link.setAttribute('aria-current', 'page');
    }
    side.append(link);
  }
  side.insertAdjacentHTML('beforeend', '<a href="../frontend/Home.html" class="out" id="logout">Log out</a>');
  document.body.prepend(side);
  document.querySelector('main').insertAdjacentHTML('afterbegin',
    '<div class="top"><button type="button" id="menu" aria-controls="side" aria-expanded="false" aria-label="Menu">☰</button><span class="who" id="who"></span></div>');
  const menu = document.getElementById('menu');
  function expand(open) {
    side.classList.toggle('expanded', open);
    menu.setAttribute('aria-expanded', String(open));
    if (open) side.querySelector('.on').focus();
    else menu.focus();
  }
  menu.addEventListener('click', () => expand(!side.classList.contains('expanded')));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && side.classList.contains('expanded')) expand(false);
  });
}
if (document.body.dataset.tutorPage) mountTutorNavigation(document.body.dataset.tutorPage);
