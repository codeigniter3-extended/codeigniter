{{- $first := true -}}
window.CI_SEARCH_INDEX = [
{{- range site.Pages -}}
  {{- if ne .RelPermalink "/search.html" -}}
    {{- if not $first }},{{ end -}}
    {{- $first = false -}}
    {"title":{{ .Title | jsonify }},"url":{{ strings.TrimPrefix "/" .RelPermalink | jsonify }},"content":{{ .Plain | jsonify }}}
  {{- end -}}
{{- end -}}
];
