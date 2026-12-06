/**
 * Gitysoft SEO Premium - Classic & Metabox Editor Script
 */
function gseoSwitchTab(tabId, btn) {
	document.querySelectorAll('.gseo-tab-content').forEach(function (el) {
		el.classList.remove('active');
	});
	document.querySelectorAll('.gseo-tab-btn').forEach(function (el) {
		el.classList.remove('active');
	});
	var target = document.getElementById(tabId);
	if (target) {
		target.classList.add('active');
	}
	if (btn) {
		btn.classList.add('active');
	}
}

function gseoSetPreviewMode(mode) {
	var box = document.getElementById('gseo-preview-box');
	var btnM = document.getElementById('btn-preview-mobile');
	var btnD = document.getElementById('btn-preview-desktop');
	if (!box || !btnM || !btnD) {
		return;
	}
	if (mode === 'mobile') {
		box.style.maxWidth = '420px';
		box.style.borderRadius = '12px';
		btnM.classList.add('active');
		btnD.classList.remove('active');
	} else {
		box.style.maxWidth = '600px';
		box.style.borderRadius = '4px';
		btnD.classList.add('active');
		btnM.classList.remove('active');
	}
}

function gseoUpdateTitle(val) {
	var count = val.length;
	var countEl = document.getElementById('gseo-title-count');
	var liveTitleEl = document.getElementById('gseo-live-title');
	var bar = document.getElementById('gseo-title-progress');
	var rec = document.getElementById('gseo-title-recommendation');
	if (!countEl || !liveTitleEl || !bar || !rec) {
		return;
	}

	var defaultTitle = (window.gseoMetaboxData && window.gseoMetaboxData.defaultTitle) ? window.gseoMetaboxData.defaultTitle : '';
	countEl.textContent = String(count);
	liveTitleEl.textContent = val || defaultTitle;

	var pct = Math.min(100, Math.round((count / 60) * 100));
	bar.style.width = pct + '%';

	if (count === 0) {
		bar.style.background = '#E8E4F2';
		rec.textContent = '';
	} else if (count < 35) {
		bar.style.background = '#F59E0B';
		rec.style.color = '#F59E0B';
		rec.textContent = 'Too short';
	} else if (count <= 60) {
		bar.style.background = '#16A34A';
		rec.style.color = '#16A34A';
		rec.textContent = 'Optimal length (Google ideal)';
	} else {
		bar.style.background = '#DC2626';
		rec.style.color = '#DC2626';
		rec.textContent = 'Too long (will be cut off in SERP)';
	}
	gseoRunAnalysis();
}

function gseoUpdateDesc(val) {
	var count = val.length;
	var countEl = document.getElementById('gseo-desc-count');
	var liveDescEl = document.getElementById('gseo-live-desc');
	var bar = document.getElementById('gseo-desc-progress');
	var rec = document.getElementById('gseo-desc-recommendation');
	if (!countEl || !liveDescEl || !bar || !rec) {
		return;
	}

	countEl.textContent = String(count);
	liveDescEl.textContent = val || 'Please enter meta description...';

	var pct = Math.min(100, Math.round((count / 160) * 100));
	bar.style.width = pct + '%';

	if (count === 0) {
		bar.style.background = '#E8E4F2';
		rec.textContent = '';
	} else if (count < 120) {
		bar.style.background = '#F59E0B';
		rec.style.color = '#F59E0B';
		rec.textContent = 'Too short';
	} else if (count <= 160) {
		bar.style.background = '#16A34A';
		rec.style.color = '#16A34A';
		rec.textContent = 'Optimal length (Google ideal)';
	} else {
		bar.style.background = '#DC2626';
		rec.style.color = '#DC2626';
		rec.textContent = 'Too long (Google will truncate)';
	}
	gseoRunAnalysis();
}

function gseoAddRelatedKeyword() {
	var input = document.getElementById('gseo_new_related_kw');
	var container = document.getElementById('gseo-kw-chips');
	if (!input || !container) {
		return;
	}
	var val = input.value.trim();
	if (!val) {
		return;
	}

	var chip = document.createElement('span');
	chip.className = 'gseo-kw-chip';

	var label = document.createElement('span');
	label.textContent = val;

	var removeBtn = document.createElement('button');
	removeBtn.type = 'button';
	removeBtn.textContent = '\u00D7';
	removeBtn.addEventListener('click', function () {
		gseoRemoveKeywordChip(removeBtn);
	});

	chip.appendChild(label);
	chip.appendChild(document.createTextNode(' '));
	chip.appendChild(removeBtn);
	container.appendChild(chip);

	input.value = '';
	gseoUpdateKeywords();
}

function gseoRemoveKeywordChip(btn) {
	if (btn && btn.parentElement) {
		btn.parentElement.remove();
	}
	gseoUpdateKeywords();
}

function gseoUpdateKeywords() {
	var primaryEl = document.getElementById('gseo_primary_kw');
	var hiddenEl = document.getElementById('gseo_focus_keywords');
	if (!primaryEl || !hiddenEl) {
		return;
	}
	var primary = primaryEl.value.trim();
	var chips = document.querySelectorAll('#gseo-kw-chips .gseo-kw-chip span:first-child');
	var list = [];
	if (primary) {
		list.push(primary);
	}
	chips.forEach(function (c) {
		list.push(c.textContent.trim());
	});
	hiddenEl.value = list.join(', ');
	gseoRunAnalysis();
}

function gseoRunAnalysis() {
	var titleInput = document.getElementById('gseo_title_input');
	var descInput = document.getElementById('gseo_desc_input');
	var primaryInput = document.getElementById('gseo_primary_kw');
	var itemsContainer = document.getElementById('gseo-analysis-items');
	if (!titleInput || !descInput || !primaryInput || !itemsContainer) {
		return;
	}

	var title = (titleInput.value || '').toLowerCase();
	var desc = (descInput.value || '').toLowerCase();
	var kw = (primaryInput.value || '').toLowerCase().trim();
	var checks = [];

	if (!kw) {
		checks.push({ status: 'red', text: 'No focus keyphrase was set. Set a focus keyphrase to enable full SEO analysis.' });
	} else {
		checks.push({ status: 'green', text: 'Focus keyphrase is set: "' + kw + '"' });
		if (title.indexOf(kw) !== -1) {
			checks.push({ status: 'green', text: 'Keyphrase appears in the SEO title.' });
		} else {
			checks.push({ status: 'red', text: 'Keyphrase does not appear in the SEO title.' });
		}
		if (desc.indexOf(kw) !== -1) {
			checks.push({ status: 'green', text: 'Keyphrase appears in the meta description.' });
		} else {
			checks.push({ status: 'orange', text: 'Keyphrase does not appear in the meta description.' });
		}
	}

	var tLen = title.length;
	if (tLen >= 35 && tLen <= 60) {
		checks.push({ status: 'green', text: 'SEO title has an optimal length (' + tLen + ' characters).' });
	} else if (tLen > 60) {
		checks.push({ status: 'red', text: 'SEO title is too long (' + tLen + ' characters). Optimal is under 60.' });
	} else if (tLen > 0) {
		checks.push({ status: 'orange', text: 'SEO title is short (' + tLen + ' characters).' });
	}

	var dLen = desc.length;
	if (dLen >= 120 && dLen <= 160) {
		checks.push({ status: 'green', text: 'Meta description length is optimal (' + dLen + ' characters).' });
	} else if (dLen > 160) {
		checks.push({ status: 'red', text: 'Meta description is too long (' + dLen + ' characters). Optimal is under 160.' });
	} else if (dLen > 0) {
		checks.push({ status: 'orange', text: 'Meta description is short (' + dLen + ' characters).' });
	}

	itemsContainer.textContent = '';
	var greenCount = 0;
	checks.forEach(function (c) {
		var color = (c.status === 'green') ? '#16A34A' : ((c.status === 'orange') ? '#F59E0B' : '#DC2626');
		if (c.status === 'green') {
			greenCount++;
		}
		var row = document.createElement('div');
		row.style.cssText = 'display:flex; align-items:center; gap:8px; font-size:13px;';

		var dot = document.createElement('span');
		dot.style.cssText = 'display:inline-block; width:10px; height:10px; border-radius:50%; background:' + color + '; flex-shrink:0;';

		var msg = document.createElement('span');
		msg.style.color = '#374151';
		msg.textContent = c.text;

		row.appendChild(dot);
		row.appendChild(msg);
		itemsContainer.appendChild(row);
	});

	var headerDot = document.getElementById('gseo-header-dot');
	var trafficBadge = document.getElementById('gseo-traffic-badge');
	var scoreText = document.getElementById('gseo-score-text');
	if (!headerDot || !trafficBadge || !scoreText) {
		return;
	}

	if (greenCount >= 4) {
		headerDot.style.background = '#16A34A';
		trafficBadge.style.background = '#DCFCE7';
		trafficBadge.style.color = '#16A34A';
		scoreText.textContent = 'SEO: Good';
	} else if (greenCount >= 2) {
		headerDot.style.background = '#F59E0B';
		trafficBadge.style.background = '#FEF3C7';
		trafficBadge.style.color = '#F59E0B';
		scoreText.textContent = 'SEO: OK';
	} else {
		headerDot.style.background = '#DC2626';
		trafficBadge.style.background = '#FEE2E2';
		trafficBadge.style.color = '#DC2626';
		scoreText.textContent = 'SEO: Needs Improvement';
	}
}

document.addEventListener('DOMContentLoaded', function () {
	var titleInput = document.getElementById('gseo_title_input');
	var descInput = document.getElementById('gseo_desc_input');
	if (titleInput) {
		gseoUpdateTitle(titleInput.value);
	}
	if (descInput) {
		gseoUpdateDesc(descInput.value);
	}
});
