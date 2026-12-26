#!/usr/bin/env bash
# Regenerate the translation template and the files WordPress reads.
#
#   bin/update-translations.sh
#
# 1. languages/integrate-github-pages.pot from the plugin's code.
# 2. Each languages/*.po gets the template's new and changed texts (left
#    untranslated, for a translator to fill in) and loses the removed ones.
# 3. Each .po is compiled to the .mo file PHP reads and to the .json files the
#    block editor reads (one per JavaScript file).
#
# Needs WP-CLI (`wp`) with its i18n command; set WP=... to use another path,
# such as WP="php wp-cli.phar".
set -euo pipefail
cd "$(dirname "$0")/.."
WP=${WP:-wp}
DOMAIN=integrate-github-pages

$WP i18n make-pot . "languages/$DOMAIN.pot" \
	--exclude=cielo-license,vendor,tests,docs,bin,dist,node_modules \
	--headers='{"Report-Msgid-Bugs-To":"https://github.com/qrussell/integrate-github-pages/issues"}'

shopt -s nullglob
po_files=(languages/"$DOMAIN"-*.po)
if [ ${#po_files[@]} -eq 0 ]; then
	exit 0
fi
$WP i18n update-po "languages/$DOMAIN.pot" languages
rm -f languages/"$DOMAIN"-*.mo languages/"$DOMAIN"-*.json
$WP i18n make-mo languages
$WP i18n make-json languages

for po in "${po_files[@]}"; do
	# Counted only where gettext (msgattrib) is installed.
	missing=$(msgattrib --untranslated --no-obsolete "$po" 2>/dev/null | grep -c '^msgid ' || true)
	# The header counts as one msgid.
	if [ "${missing:-0}" -gt 1 ]; then
		echo "$po: $((missing - 1)) texts still need a translation."
	fi
done
