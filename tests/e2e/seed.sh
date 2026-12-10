#!/bin/sh
# Puts the e2e site into a known state. Safe to run again: it resets the plugin and the content every time.
set -eu
WP="wp --path=/var/www/html"

until [ -f /var/www/html/wp-config.php ]; do sleep 1; done
until $WP db check >/dev/null 2>&1; do sleep 2; done

$WP core is-installed 2>/dev/null || $WP core install --url=http://wordpress --title="APH e2e" \
	--admin_user=admin --admin_password=admin --admin_email=admin@example.org --skip-email
$WP option update siteurl http://wordpress >/dev/null
$WP option update home http://wordpress >/dev/null
$WP rewrite structure '' >/dev/null
$WP option update comment_moderation 0 >/dev/null
$WP option update comment_previously_approved 0 >/dev/null
$WP option update comment_registration 0 >/dev/null
$WP option update default_comment_status open >/dev/null

# Fresh plugin state, as on a first activation
$WP plugin deactivate aph-prism-highlighter >/dev/null 2>&1 || true
$WP option delete aphph_options aphph_plugin_version aphph_notice aphph_phdata >/dev/null 2>&1 || true
$WP plugin activate aph-prism-highlighter
$WP theme activate aphph-classic

# Content
IDS="$($WP post list --post_type=post,page --post_status=any --format=ids)"
[ -z "$IDS" ] || $WP post delete $IDS --force >/dev/null
CIDS="$($WP comment list --format=ids)"
[ -z "$CIDS" ] || $WP comment delete $CIDS --force >/dev/null

$WP user get author_e2e >/dev/null 2>&1 || $WP user create author_e2e author@example.org --role=author --user_pass=author >/dev/null
$WP user get contributor_e2e >/dev/null 2>&1 || $WP user create contributor_e2e contributor@example.org --role=contributor --user_pass=contributor >/dev/null

CODE_POST='<p>Intro</p>
<pre class="lang:php mark:2 class:foo">&lt;?php
$code = &#039;example&#039;;
echo $code;
</pre>
<pre class="lang:css">a { color: red; }
b { color: blue; }</pre>
<pre class="lang:php gutter:true start:5">&lt;?php
echo 5;
echo 6;</pre>
<pre class="lang:adddarkplain">Just some plain text
on two lines</pre>
<pre class="lang:javascript gutter:false">const a = 1;
console.log(a);</pre>'
$WP post create --post_status=publish --post_name=e2e-code --post_title="Code" --post_content="$CODE_POST" >/dev/null

$WP post create --post_status=publish --post_name=e2e-plain --post_title="Plain" --post_content='<p>No code here.</p><pre>just a pre</pre>' >/dev/null

PY_POST='<pre class="lang:python">def f(x):
    return x * 2</pre>
<pre class="lang:ruby">puts [1, 2].map { |x| x * 2 }</pre>'
$WP post create --post_status=publish --post_name=e2e-python --post_title="Python" --post_content="$PY_POST" >/dev/null

PID="$($WP post create --post_status=publish --post_name=e2e-comments --post_title="Comments" --post_content='<p>Comments below.</p>' --porcelain)"
$WP comment create --comment_post_ID="$PID" --comment_content='<pre class="lang:css">a { color: green; }</pre>' \
	--comment_author=admin --comment_author_email=admin@example.org --user_id=1 --comment_approved=1 >/dev/null

echo "seeded: plugin $($WP plugin get aph-prism-highlighter --field=version), WordPress $($WP core version)"
