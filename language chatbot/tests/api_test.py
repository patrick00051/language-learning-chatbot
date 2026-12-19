"""Run against the PHP server. --integration requires a real test MySQL database."""
import argparse
import json
import urllib.request
import urllib.error
import urllib.parse
import http.cookiejar
import uuid

parser = argparse.ArgumentParser()
parser.add_argument('--base', default='http://localhost:8000/index.php')
parser.add_argument('--integration', action='store_true')
args = parser.parse_args()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
count = 0

def request(route, method='GET', body=None, header=True, opener=client, raw=None):
    url = args.base + '?route=' + urllib.parse.quote(route, safe='')
    headers = {'Accept': 'application/json'}
    if header and method != 'GET': headers['X-LinguaFlow-Request'] = '1'
    data = raw if raw is not None else json.dumps(body).encode() if body is not None else None
    if data is not None: headers['Content-Type'] = 'application/json'
    req = urllib.request.Request(url, data=data, headers=headers, method=method)
    try:
        with opener.open(req, timeout=10) as resp: return resp.status, json.load(resp)
    except urllib.error.HTTPError as exc: return exc.code, json.load(exc)

def check(label, result, status):
    global count
    actual, payload = result
    assert actual == status, (label, actual, payload)
    assert payload['success'] == (status < 400), (label, payload)
    count += 1
    print('PASS:', label, actual)
    return payload.get('data', {})

check('Unknown route', request('missing'), 404)
check('Wrong HTTP method', request('auth/signup'), 405)
check('Unauthenticated profile', request('profile'), 401)
check('Unauthenticated update', request('profile', 'PUT', {}), 401)
check('Unauthenticated deletion', request('profile', 'DELETE', {}), 401)
check('Missing security header', request('auth/signup','POST',{},header=False), 403)
check('Missing JSON content type', request('auth/signup','POST'), 415)
check('Invalid JSON', request('auth/signup','POST',raw=b'{'), 400)
check('JSON array rejected', request('auth/signup','POST',raw=b'[]'), 400)
check('Invalid signup', request('auth/signup','POST',{}), 422)
check('Invalid login', request('auth/login','POST',{}), 422)
check('Logout without login', request('auth/logout','POST'), 200)

if args.integration:
    email = 'test-' + uuid.uuid4().hex + '@example.test'
    body = {'name':'Test Student','email':email,'password':'Example123','confirmPassword':'Example123','role':'student'}
    registered = False
    deleted = False
    try:
        user = check('Signup', request('auth/signup','POST',body), 201)['user']
        registered = True
        assert user['email'] == email and user['role'] == 'student' and 'password_hash' not in user and 'password' not in user
        check('Duplicate email', request('auth/signup','POST',body), 409)
        check('Read profile', request('profile'), 200)
        updated = {'name':'Updated Name','preferredLanguage':'French','learningGoal':'Grammar'}
        check('Update profile', request('profile','PUT',updated), 200)
        check('Reject role tampering', request('profile','PUT',dict(updated, role='admin')), 422)
        check('Logout', request('auth/logout','POST'), 200)
        check('Protected after logout', request('profile'), 401)
        check('Wrong password', request('auth/login','POST',{'email':email,'password':'Wrong123'}), 401)
        check('Correct login', request('auth/login','POST',{'email':email,'password':'Example123'}), 200)
        user = check('Profile persists', request('profile'), 200)['user']
        assert all(user[k] == v for k,v in updated.items())
        outsider = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        check('Separate session blocked', request('profile',opener=outsider),401)
        check('Wrong deletion password', request('profile','DELETE',{'password':'Wrong123'}),403)
        check('Delete own account', request('profile','DELETE',{'password':'Example123'}),200)
        deleted = True
        check('Deleted account cannot login', request('auth/login','POST',{'email':email,'password':'Example123'}),401)
        check('Session destroyed after delete', request('profile'),401)
    finally:
        if registered and not deleted:
            print('Test account may remain; delete it from the test database if needed:', email)
print(count, 'HTTP checks passed.')
