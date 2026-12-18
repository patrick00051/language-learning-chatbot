const $ = s => document.querySelector(s);
const search = $('#analytics-search');
const language = $('#analytics-language');
const levels = ['Beginner', 'Intermediate', 'Advanced'];

let dashboard = null;

const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;',
  '"': '&quot;', "'": '&#39;'
}[c]));

const number = v => Number(v) || 0;
const percent = v => Math.min(100, Math.max(0, number(v)));

function barRow(name, width, value, low = false) {
  return `<div class="analytics-bar-row">
    <span class="analytics-bar-name">${esc(name)}</span>
    <div class="analytics-bar-track">
      <div class="analytics-bar-fill${low ? ' low' : ''}"
        style="width:${percent(width)}%"></div>
    </div>
    <span class="analytics-bar-value">${esc(value)}</span>
  </div>`;
}

// Match backend dates to Monday–Sunday of the current week.
function weeklyCounts(activity) {
  const monday = new Date();
  monday.setHours(0, 0, 0, 0);
  monday.setDate(monday.getDate() - (monday.getDay() + 6) % 7);

  return ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((day, i) => {
    const date = new Date(monday);
    date.setDate(monday.getDate() + i);

    const key = [
      date.getFullYear(),
      String(date.getMonth() + 1).padStart(2, '0'),
      String(date.getDate()).padStart(2, '0')
    ].join('-');

    const match = activity.find(a => a.session_day === key);
    return { day, count: match ? number(match.sessions) : 0 };
  });
}

function render() {
  if (!dashboard) return;

  const q = search.value.trim().toLowerCase();
  const lang = language.value;
  const progress = dashboard.studentProgress ?? [];
  const list = progress.filter(s =>
    String(s.student_name ?? '').toLowerCase().includes(q) &&
    (lang === 'All' || s.language === lang)
  );

  const quizById = new Map(
    (dashboard.quizScores ?? []).map(s => [String(s.student_id), s])
  );
  const hasQuiz = s => s.quiz_average !== null &&
    s.quiz_average !== undefined;
  const needsPractice = s =>
    s.needs_practice === true || s.needs_practice === 1 ||
    s.needs_practice === '1';

  // Summary cards show totals for the tutor.
  const summary = dashboard.summary ?? {};
  $('#sum-students').textContent = number(summary.studentsReviewed);
  $('#sum-quiz').textContent = progress.some(hasQuiz)
    ? number(summary.averageQuizScore) + '%' : '–';
  $('#sum-sessions').textContent = number(summary.sessionsThisWeek);
  $('#sum-support').textContent = number(summary.needSupport);

  $('#analytics-empty').hidden = list.length > 0;
  $('#analytics-content').hidden = list.length === 0;
  if (!list.length) return;

  // Quiz scores for the students shown.
  $('#quiz-bars').innerHTML = list.map(s => {
    const quiz = quizById.get(String(s.student_id));
    const score = quiz?.average_score;
    const available = score !== null && score !== undefined;
    return barRow(s.student_name, available ? score : 0,
      available ? number(score) + '%' : 'No quizzes');
  }).join('');

  // Activity and proficiency charts show the tutor's totals.
  const days = weeklyCounts(dashboard.weeklyActivity ?? []);
  const maxDay = Math.max(1, ...days.map(d => d.count));
  $('#activity-columns').innerHTML = days.map(d =>
    `<div class="analytics-column">
      <span class="analytics-column-value">${d.count}</span>
      <div class="analytics-column-bar"
        style="height:${Math.round(d.count / maxDay * 150)}px"></div>
      <span class="analytics-column-day">${d.day}</span>
    </div>`
  ).join('');

  const proficiency = dashboard.proficiencyLevels ?? [];
  const total = proficiency.reduce((n, p) => n + number(p.student_count), 0);
  $('#level-bars').innerHTML = levels.map(level => {
    const match = proficiency.find(p =>
      String(p.proficiency_level).toLowerCase() === level.toLowerCase());
    const count = number(match?.student_count);
    return barRow(level, total ? count / total * 100 : 0,
      count + (count === 1 ? ' student' : ' students'));
  }).join('');

  const mistakes = (dashboard.commonMistakes ?? []).filter(m =>
    lang === 'All' || m.language === lang);
  const maxMistake = Math.max(1, ...mistakes.map(m => number(m.occurrences)));
  $('#mistakes').innerHTML = mistakes.length ? mistakes.map(m =>
    `<div class="analytics-mistake">
      <div class="analytics-mistake-top">
        <span class="analytics-mistake-text">
          <span class="analytics-mistake-lang">${esc(m.language)}</span>
          ${esc(m.mistake_text)}
        </span>
        <span class="analytics-mistake-count">${number(m.occurrences)} times</span>
      </div>
      <div class="analytics-bar-track">
        <div class="analytics-bar-fill"
          style="width:${percent(number(m.occurrences) / maxMistake * 100)}%"></div>
      </div>
    </div>`
  ).join('') : '<p>No mistakes recorded.</p>';

  $('#analytics-rows').innerHTML = list.map(s => {
    const score = hasQuiz(s) ? number(s.quiz_average) : 0;
    const trend = s.trend || 'Not enough data';
    const trendClass = trend === 'Improving' ? 'up' :
      trend === 'Declining' ? 'down' : '';

    return `<tr>
      <td><div class="analytics-person">
        <div class="analytics-avatar">${esc(String(s.student_name ?? '?')[0])}</div>
        <strong>${esc(s.student_name)}</strong>
      </div></td>
      <td>${esc(s.language || '–')}</td>
      <td><span class="analytics-level">${esc(s.level || '–')}</span></td>
      <td><div class="analytics-progress">
        <div class="analytics-bar-track">
          <div class="analytics-bar-fill" style="width:${percent(score)}%"></div>
        </div>
        <span>${hasQuiz(s) ? score + '%' : '–'}</span>
      </div></td>
      <td>${number(s.sessions_this_week)}</td>
      <td><span class="analytics-trend ${trendClass}">${esc(trend)}</span></td>
      <td>${esc(s.weak_area || (needsPractice(s) ? 'Needs practice' : '–'))}</td>
    </tr>`;
  }).join('');
}

async function loadAnalytics() {
  try {
    const response = await apiRequest('tutor/analytics');
    dashboard = response.data;
    const profile = await apiRequest('profile');
    document.getElementById('who').textContent = profile.data.user.name;
    render();
  } catch (error) {
    if (error.status === 401) return location.replace('../frontend/Login.html');
    if (error.status === 403) return location.replace('../frontend/Profile.html');
    $('#analytics-content').hidden = true;
    $('#analytics-empty').hidden = false;
    $('#analytics-empty').textContent = 'Unable to load tutor analytics.';
    console.error(error);
  }
}

search.addEventListener('input', render);
language.addEventListener('change', render);

loadAnalytics();

const menu = $('#menu');
function toggleSidebar(open) {
  $('#side').classList.toggle('expanded', open);
  menu.setAttribute('aria-expanded', String(open));
}
menu.addEventListener('click', () => toggleSidebar(menu.getAttribute('aria-expanded') !== 'true'));
document.addEventListener('keydown', event => {
  if (event.key === 'Escape') toggleSidebar(false);
});
