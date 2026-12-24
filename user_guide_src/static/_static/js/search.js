/*
 * Client-side documentation search for the Hugo user guide.
 *
 * Query handling, Porter stemming, object matching, and result scoring are
 * modeled after Sphinx's searchtools.js (Sphinx license).
 */
(function () {
  'use strict';

  /*
   * Porter Stemmer, from Sphinx searchtools.js.
   *
   * :copyright: Copyright 2007-2017 by the Sphinx team, see AUTHORS.
   * :license: BSD, see LICENSE for details.
   */
  var Stemmer = function () {
    var step2list = {
      ational: 'ate',
      tional: 'tion',
      enci: 'ence',
      anci: 'ance',
      izer: 'ize',
      bli: 'ble',
      alli: 'al',
      entli: 'ent',
      eli: 'e',
      ousli: 'ous',
      ization: 'ize',
      ation: 'ate',
      ator: 'ate',
      alism: 'al',
      iveness: 'ive',
      fulness: 'ful',
      ousness: 'ous',
      aliti: 'al',
      iviti: 'ive',
      biliti: 'ble',
      logi: 'log'
    };

    var step3list = {
      icate: 'ic',
      ative: '',
      alize: 'al',
      iciti: 'ic',
      ical: 'ic',
      ful: '',
      ness: ''
    };

    var c = '[^aeiou]';
    var v = '[aeiouy]';
    var C = c + '[^aeiouy]*';
    var V = v + '[aeiou]*';

    var mgr0 = '^(' + C + ')?' + V + C;
    var meq1 = '^(' + C + ')?' + V + C + '(' + V + ')?$';
    var mgr1 = '^(' + C + ')?' + V + C + V + C;
    var s_v = '^(' + C + ')?' + v;

    this.stemWord = function (w) {
      var stem;
      var suffix;
      var firstch;

      if (w.length < 3) {
        return w;
      }

      var re;
      var re2;
      var re3;
      var re4;

      firstch = w.substr(0, 1);
      if (firstch === 'y') {
        w = firstch.toUpperCase() + w.substr(1);
      }

      // Step 1a
      re = /^(.+?)(ss|i)es$/;
      re2 = /^(.+?)([^s])s$/;

      if (re.test(w)) {
        w = w.replace(re, '$1$2');
      } else if (re2.test(w)) {
        w = w.replace(re2, '$1$2');
      }

      // Step 1b
      re = /^(.+?)eed$/;
      re2 = /^(.+?)(ed|ing)$/;
      if (re.test(w)) {
        var fp = re.exec(w);
        re = new RegExp(mgr0);
        if (re.test(fp[1])) {
          re = /.$/;
          w = w.replace(re, '');
        }
      } else if (re2.test(w)) {
        var fp = re2.exec(w);
        stem = fp[1];
        re2 = new RegExp(s_v);
        if (re2.test(stem)) {
          w = stem;
          re2 = /(at|bl|iz)$/;
          re3 = new RegExp('([^aeiouylsz])\\1$');
          re4 = new RegExp('^' + C + v + '[^aeiouwxy]$');
          if (re2.test(w)) {
            w = w + 'e';
          } else if (re3.test(w)) {
            re = /.$/;
            w = w.replace(re, '');
          } else if (re4.test(w)) {
            w = w + 'e';
          }
        }
      }

      // Step 1c
      re = /^(.+?)y$/;
      if (re.test(w)) {
        var fp = re.exec(w);
        stem = fp[1];
        re = new RegExp(s_v);
        if (re.test(stem)) {
          w = stem + 'i';
        }
      }

      // Step 2
      re = /^(.+?)(ational|tional|enci|anci|izer|bli|alli|entli|eli|ousli|ization|ation|ator|alism|iveness|fulness|ousness|aliti|iviti|biliti|logi)$/;
      if (re.test(w)) {
        var fp = re.exec(w);
        stem = fp[1];
        suffix = fp[2];
        re = new RegExp(mgr0);
        if (re.test(stem)) {
          w = stem + step2list[suffix];
        }
      }

      // Step 3
      re = /^(.+?)(icate|ative|alize|iciti|ical|ful|ness)$/;
      if (re.test(w)) {
        var fp = re.exec(w);
        stem = fp[1];
        suffix = fp[2];
        re = new RegExp(mgr0);
        if (re.test(stem)) {
          w = stem + step3list[suffix];
        }
      }

      // Step 4
      re = /^(.+?)(al|ance|ence|er|ic|able|ible|ant|ement|ment|ent|ou|ism|ate|iti|ous|ive|ize)$/;
      re2 = /^(.+?)(s|t)(ion)$/;
      if (re.test(w)) {
        var fp = re.exec(w);
        stem = fp[1];
        re = new RegExp(mgr1);
        if (re.test(stem)) {
          w = stem;
        }
      } else if (re2.test(w)) {
        var fp = re2.exec(w);
        stem = fp[1] + fp[2];
        re2 = new RegExp(mgr1);
        if (re2.test(stem)) {
          w = stem;
        }
      }

      // Step 5
      re = /^(.+?)e$/;
      if (re.test(w)) {
        var fp = re.exec(w);
        stem = fp[1];
        re = new RegExp(mgr1);
        re2 = new RegExp(meq1);
        re3 = new RegExp('^' + C + v + '[^aeiouwxy]$');
        if (re.test(stem) || (re2.test(stem) && !re3.test(stem))) {
          w = stem;
        }
      }
      re = /ll$/;
      re2 = new RegExp(mgr1);
      if (re.test(w) && re2.test(w)) {
        re = /.$/;
        w = w.replace(re, '');
      }

      if (firstch === 'y') {
        w = firstch.toLowerCase() + w.substr(1);
      }
      return w;
    };
  };

  var Scorer = {
    objNameMatch: 11,
    objPartialMatch: 6,
    objPrio: {0: 15, 1: 5, 2: -5},
    objPrioDefault: 0,
    title: 15,
    term: 5
  };

  var stopwords = [
    'a', 'and', 'are', 'as', 'at', 'be', 'but', 'by', 'for', 'if', 'in',
    'into', 'is', 'it', 'near', 'no', 'not', 'of', 'on', 'or', 'such',
    'that', 'the', 'their', 'then', 'there', 'these', 'they', 'this', 'to',
    'was', 'will', 'with'
  ];

  var stopwordMap = {};
  for (var sw = 0; sw < stopwords.length; sw++) {
    stopwordMap[stopwords[sw]] = true;
  }

  function splitQuery(query) {
    var tokens = String(query).match(/[A-Za-z0-9_]+/g);
    return tokens || [];
  }

  function getQueryParam(name) {
    var query = window.location.search.substring(1);
    var parts = query.split('&');
    for (var i = 0; i < parts.length; i++) {
      var pair = parts[i].split('=');
      var key = decodeURIComponent((pair[0] || '').replace(/\+/g, ' '));
      if (key === name) {
        try {
          return decodeURIComponent((pair[1] || '').replace(/\+/g, ' '));
        } catch (e) {
          return (pair[1] || '').replace(/\+/g, ' ');
        }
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

  function addTerm(map, word, docIndex) {
    var list = map[word];
    if (!list) {
      map[word] = [docIndex];
    } else if (list[list.length - 1] !== docIndex) {
      list.push(docIndex);
    }
  }

  function forEachToken(text, callback) {
    var re = /[A-Za-z0-9_]+/g;
    var match;
    while ((match = re.exec(text)) !== null) {
      callback(match[0].toLowerCase());
    }
  }

  function buildIndex(entries) {
    var index = {
      urls: [],
      titles: [],
      terms: Object.create(null),
      titleterms: Object.create(null),
      objects: [],
      objnames: {
        0: ['php', 'class', 'PHP class'],
        1: ['php', 'method', 'PHP method'],
        2: ['php', 'function', 'PHP function']
      }
    };
    var typeMap = {class: 0, method: 1, 'function': 2};
    var stemmer = new Stemmer();
    var stemCache = Object.create(null);

    function stem(word) {
      var value = stemCache[word];
      if (value === undefined) {
        value = stemmer.stemWord(word);
        stemCache[word] = value;
      }
      return value;
    }

    for (var i = 0; i < entries.length; i++) {
      var entry = entries[i];
      index.urls.push(entry.url);
      index.titles.push(entry.title || '');

      forEachToken(entry.content || '', function (word) {
        if (stopwordMap[word]) {
          return;
        }
        addTerm(index.terms, stem(word), i);
      });

      forEachToken(entry.title || '', function (word) {
        if (stopwordMap[word]) {
          return;
        }
        addTerm(index.titleterms, stem(word), i);
      });

      var headings = entry.headings || [];
      for (var h = 0; h < headings.length; h++) {
        forEachToken(headings[h], function (word) {
          if (stopwordMap[word]) {
            return;
          }
          addTerm(index.titleterms, stem(word), i);
        });
      }

      var objects = entry.objects || [];
      for (var j = 0; j < objects.length; j++) {
        var object = objects[j];
        index.objects.push({
          name: object.name,
          doc: i,
          objtype: typeMap[object.type] !== undefined ? typeMap[object.type] : 2,
          prio: 1
        });
      }
    }

    return index;
  }

  function containsDoc(list, file) {
    if (list === undefined) {
      return false;
    }
    if (typeof list === 'number') {
      return list === file;
    }
    for (var i = 0; i < list.length; i++) {
      if (list[i] === file) {
        return true;
      }
    }
    return false;
  }

  function performObjectSearch(object, otherterms, index) {
    var results = [];
    var objects = index.objects;

    for (var i = 0; i < objects.length; i++) {
      var item = objects[i];
      var fullname = item.name;
      if (fullname.toLowerCase().indexOf(object) === -1) {
        continue;
      }

      var score = 0;
      var parts = fullname.split('.');
      if (fullname === object || parts[parts.length - 1] === object) {
        score += Scorer.objNameMatch;
      } else if (parts[parts.length - 1].indexOf(object) > -1) {
        score += Scorer.objPartialMatch;
      }

      var objname = index.objnames[item.objtype][2];
      var title = index.titles[item.doc];

      if (otherterms.length > 0) {
        var haystack = (' ' + fullname + ' ' + objname + ' ' + title).toLowerCase();
        var allfound = true;
        for (var k = 0; k < otherterms.length; k++) {
          if (haystack.indexOf(otherterms[k]) === -1) {
            allfound = false;
            break;
          }
        }
        if (!allfound) {
          continue;
        }
      }

      var descr = objname + ', in ' + title;
      var anchor = fullname;
      if (Scorer.objPrio.hasOwnProperty(item.prio)) {
        score += Scorer.objPrio[item.prio];
      } else {
        score += Scorer.objPrioDefault;
      }

      results.push({
        url: index.urls[item.doc],
        title: fullname,
        anchor: anchor,
        descr: descr,
        score: score
      });
    }

    return results;
  }

  function performTermsSearch(searchterms, excluded, index) {
    var results = [];
    var terms = index.terms;
    var titleterms = index.titleterms;
    var fileMap = Object.create(null);
    var scoreMap = Object.create(null);

    for (var i = 0; i < searchterms.length; i++) {
      var word = searchterms[i];
      var termFiles = terms[word];
      var titleFiles = titleterms[word];

      if (termFiles === undefined && titleFiles === undefined) {
        break;
      }

      var fileScores = {};
      var j;
      if (termFiles !== undefined) {
        for (j = 0; j < termFiles.length; j++) {
          fileScores[termFiles[j]] = Scorer.term;
        }
      }
      if (titleFiles !== undefined) {
        for (j = 0; j < titleFiles.length; j++) {
          fileScores[titleFiles[j]] = Scorer.title;
        }
      }

      for (var file in fileScores) {
        if (!scoreMap[file]) {
          scoreMap[file] = Object.create(null);
        }
        scoreMap[file][word] = fileScores[file];

        if (fileMap[file]) {
          if (fileMap[file].indexOf(word) === -1) {
            fileMap[file].push(word);
          }
        } else {
          fileMap[file] = [word];
        }
      }
    }

    for (var resultFile in fileMap) {
      var matchedWords = fileMap[resultFile];
      if (matchedWords.length !== searchterms.length) {
        continue;
      }

      var valid = true;
      for (var e = 0; e < excluded.length; e++) {
        var excludedWord = excluded[e];
        var termList = terms[excludedWord];
        var titleList = titleterms[excludedWord];
        if (termList === resultFile || titleList === resultFile ||
            containsDoc(termList, resultFile) || containsDoc(titleList, resultFile)) {
          valid = false;
          break;
        }
      }
      if (!valid) {
        continue;
      }

      var bestScore = 0;
      for (var w = 0; w < matchedWords.length; w++) {
        var score = scoreMap[resultFile][matchedWords[w]];
        if (score > bestScore) {
          bestScore = score;
        }
      }

      results.push({
        url: index.urls[resultFile],
        title: index.titles[resultFile],
        anchor: '',
        descr: null,
        score: bestScore
      });
    }

    return results;
  }

  function search(query, index) {
    var stemmer = new Stemmer();
    var searchterms = [];
    var excluded = [];
    var hlterms = [];
    var objectterms = [];
    var tmp = splitQuery(query);
    var i;

    for (i = 0; i < tmp.length; i++) {
      var token = tmp[i];
      if (token !== '') {
        objectterms.push(token.toLowerCase());
      }

      if (stopwordMap[token.toLowerCase()] || /^\d+$/.test(token) || token === '') {
        continue;
      }

      var word = stemmer.stemWord(token.toLowerCase());
      if (word.length < 3 && token.length >= 3) {
        word = token;
      }

      var appendTo;
      if (word[0] === '-') {
        appendTo = excluded;
        word = word.substr(1);
      } else {
        appendTo = searchterms;
        hlterms.push(token.toLowerCase());
      }

      if (appendTo.indexOf(word) === -1) {
        appendTo.push(word);
      }
    }

    var highlightstring = '?highlight=' + encodeURIComponent(hlterms.join(' '));
    var results = [];

    for (i = 0; i < objectterms.length; i++) {
      var otherterms = objectterms.slice(0, i).concat(objectterms.slice(i + 1));
      results = results.concat(performObjectSearch(objectterms[i], otherterms, index));
    }

    results = results.concat(performTermsSearch(searchterms, excluded, index));

    results.sort(function (a, b) {
      if (a.score > b.score) {
        return 1;
      }
      if (a.score < b.score) {
        return -1;
      }
      var left = a.title.toLowerCase();
      var right = b.title.toLowerCase();
      return (left > right) ? -1 : ((left < right) ? 1 : 0);
    });

    return {results: results, highlightstring: highlightstring};
  }

  function renderResults(container, query, results, highlightstring) {
    var html = '<h2>Search Results</h2>';

    if (!results.length) {
      html += '<p>Your search did not match any documents. Please make sure that all words are spelled correctly and that you\'ve selected enough categories.</p><ul class="search"></ul>';
    } else {
      html += '<p>Search finished, found ' + results.length + ' page(s) matching the search query.</p><ul class="search">';
      for (var i = results.length - 1; i >= 0; i--) {
        var item = results[i];
        var href = item.url + highlightstring + (item.anchor ? '#' + item.anchor : '');
        html += '<li><a href="' + escapeHtml(href) + '">' + escapeHtml(item.title) + '</a>';
        if (item.descr) {
          html += '<span> (' + escapeHtml(item.descr) + ')</span>';
        }
        html += '</li>';
      }
      html += '</ul>';
    }

    container.innerHTML = html;
  }

  var form = document.getElementById('rtd-search-form');
  var input = form ? form.querySelector('input[name="q"]') : null;
  var query = getQueryParam('q').trim();
  if (input) {
    input.value = query;
  }

  var container = document.getElementById('search-results');
  if (!container || !query) {
    return;
  }

  var index = buildIndex(window.CI_SEARCH_INDEX || []);
  var output = search(query, index);
  renderResults(container, query, output.results, output.highlightstring);
})();
