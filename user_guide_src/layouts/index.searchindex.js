{{- $first := true -}}
window.CI_SEARCH_INDEX = [
{{- range $page := site.Pages -}}
  {{- if ne $page.RelPermalink "/search.html" -}}
    {{- if not $first }},{{ end -}}
    {{- $first = false -}}
    {{- $objects := slice -}}
    {{- range findRESubmatch `<dl class="(class|method|function)">\s*<dt id="([^"]+)">` $page.Content -}}
      {{- $objects = $objects | append (dict "name" (index . 2) "type" (index . 1)) -}}
    {{- end -}}
    {{- $headings := slice -}}
    {{- range findRE `(?s)<h[1-6][^>]*>.*?</h[1-6]>` $page.Content -}}
      {{- $headings = $headings | append (. | replaceRE `<[^>]+>` " " | htmlUnescape) -}}
    {{- end -}}
    {"title":{{ $page.Title | jsonify }},"url":{{ strings.TrimPrefix "/" $page.RelPermalink | jsonify }},"content":{{ $page.Plain | htmlUnescape | jsonify }},"headings":{{ $headings | jsonify }},"objects":{{ $objects | jsonify }}}
  {{- end -}}
{{- end -}}
];
