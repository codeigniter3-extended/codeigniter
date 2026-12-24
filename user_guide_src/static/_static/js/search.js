(function () {
  'use strict';

  function getQueryParam(name) {
    var query = window.location.search.substring(1);
    var parts = query.split('&');
    for (var i = 0; i < parts.length; i++) {
      var pair = parts[i].split('=');
      if (decodeURIComponent(pair[0] || '') === name) {
        return decodeURIComponent((pair[1] || '').replace(/\+/g, ' '));
      }
    }
    return '';
  }

  function escapeHtml(value) {
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function escapeRegExp(value) {
    return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  }

  function highlight(text, terms) {
    var escaped = escapeHtml(text);
    if (!terms.length) {
      return escaped;
    }
    var pattern = new RegExp('(' + terms.map(escapeRegExp).join('|') + ')', 'gi');
    return escaped.replace(pattern, '<span class="highlighted">$1</span>');
  }

  function makeSummary(content, terms) {
    var lower = content.toLowerCase();
    var start = -1;
    for (var i = 0; i < terms.length; i++) {
      var pos = lower.indexOf(terms[i]);
      if (pos !== -1 && (start === -1 || pos < start)) {
        start = pos;
      }
    }
    if (start === -1) {
      start = 0;
    }
    var from = Math.max(start - 120, 0);
    var excerpt = content.substr(from, 300).replace(/\s+/g, ' ').trim();
    return (from > 0 ? '&hellip; ' : '') + highlight(excerpt, terms) +
      (from + 300 < content.length ? ' &hellip;' : '');
  }

  var results = document.getElementById('search-results');
  var form = document.getElementById('rtd-search-form');
  var input = form ? form.querySelector('input[name="q"]') : null;
  var query = getQueryParam('q').trim();
  if (input) {
    input.value = query;
  }
  if (!results) {
    return;
  }

  if (!query) {
    results.innerHTML = '<p>Enter search terms in the box above.</p>';
    return;
  }

  var terms = query.toLowerCase().split(/\s+/).filter(function (term) {
    return term.length > 0;
  });
  var index = window.CI_SEARCH_INDEX || [];
  var matches = [];

  for (var i = 0; i < index.length; i++) {
    var entry = index[i];
    var title = (entry.title || '');
    var content = (entry.content || '');
    var titleLower = title.toLowerCase();
    var contentLower = content.toLowerCase();
    var score = 0;
    var valid = true;

    for (var j = 0; j < terms.length; j++) {
      var term = terms[j];
      var titlePos = titleLower.indexOf(term);
      var contentPos = contentLower.indexOf(term);
      if (titlePos === -1 && contentPos === -1) {
        valid = false;
        break;
      }
      if (titlePos !== -1) {
        score += 20 + Math.max(0, 10 - titlePos / 10);
      }
      if (contentPos !== -1) {
        score += 1;
        if (contentLower.indexOf(term, contentPos + term.length) !== -1) {
          score += 2;
        }
      }
    }
    if (valid) {
      if (titleLower.indexOf(query.toLowerCase()) !== -1) {
        score += 30;
      }
      if (contentLower.indexOf(query.toLowerCase()) !== -1) {
        score += 10;
      }
      matches.push({ entry: entry, score: score });
    }
  }

  matches.sort(function (a, b) {
    if (b.score !== a.score) {
      return b.score - a.score;
    }
    return a.entry.title.localeCompare(b.entry.title);
  });

  if (!matches.length) {
    results.innerHTML = '<p>No results found for &ldquo;' + escapeHtml(query) + '&rdquo;.</p>';
    return;
  }

  var html = '<p>' + matches.length + ' result' + (matches.length === 1 ? '' : 's') +
    ' for &ldquo;' + escapeHtml(query) + '&rdquo;.</p><ul class="search">';
  var limit = Math.min(matches.length, 100);
  for (var k = 0; k < limit; k++) {
    var item = matches[k].entry;
    html += '<li><a href="' + escapeHtml(item.url) + '">' + escapeHtml(item.title) + '</a>' +
      '<div class="context">' + makeSummary(item.content || '', terms) + '</div></li>';
  }
  html += '</ul>';
  results.innerHTML = html;
})();
