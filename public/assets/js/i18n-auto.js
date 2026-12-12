(function () {
    const lang = (document.documentElement.getAttribute('data-lang') || 'en').toLowerCase();
    if (lang === 'en') return;

    const dict = {
        tl: {
            'Smart piggery management': 'Matalinong pamamahala ng babuyan',
            'Dashboard': 'Home',
            'Sows': 'Mga Inahin',
            'Breeding records': 'Pagpapalahi',
            'Care activities': 'Pag-aalaga',
            'Gestation schedule': 'Iskedyul',
            'Sign out': 'Labas',
            '← Back to dashboard': '← Bumalik',
            'Save profile changes': 'I-save',
            'Dark mode': 'Madilim',
            'Light mode': 'Maliwanag',
            'SowSure supports farm record-keeping and does not replace veterinary advice.': 'Gabay lang sa talaan ng bukid; hindi pamalit sa payo ng beterinaryo.',

            'Account & Farm': 'Account at Bukid',
            'Profile settings': 'Profile',
            'Manage your farm identity, profile photo, and language preference.': 'Ayusin ang bukid, larawan, at wika.',
            'Editable Details': 'Impormasyon',
            'Farm & account profile': 'Profile ng Bukid',
            'Full name': 'Buong pangalan',
            'Farm name': 'Pangalan ng bukid',
            'Username': 'Username',
            'Phone number': 'Telepono',
            'Language': 'Wika',
            'Active Sows': 'Aktibong Inahin',
            'Handle': 'Username',
            'Account email': 'Email',
            'Member since': 'Miyembro mula',
            'Timezone': 'Timezone',
            'Change & resize photo': 'Palitan ang photo',
            'Upload & resize photo': 'Mag-upload ng photo',
            'Resize & crop profile photo': 'I-crop ang photo',
            'Drag to reposition and use the slider to zoom.': 'I-drag at i-zoom ang larawan.',
            'Zoom': 'Zoom',
            'Cancel': 'Kansela',
            'Apply & upload (400×400)': 'I-save (400×400)',
            'You can use this username to sign in.': 'Pwedeng gamitin sa pag-sign in.',
            'Optional contact number linked to your account.': 'Opsyonal na numero.',
            'Choose English, Tagalog, or Bisaya for your workspace interface and SowSure AI.': 'Piliin ang wika para sa app at AI.',
            'Email address and password credentials are secured through Supabase Auth.': 'Protektado ng Supabase Auth.',

            'SOWSURE AI COPILOT': 'AI COPILOT',
            'Live Herd Connected': 'Konektado',
            'Open Full Workspace →': 'Buksan ang AI →',
            'Ask SowSure AI anything in English, Tagalog, or Bisaya...': 'Magtanong sa English, Tagalog, o Bisaya...',
            'Ask AI ➤': 'Itanong ➤',
            'Daily farm briefing': 'Ulat ngayon',
            '114-day farrowing prep': '114-araw na prep',
            'Isolated sow checklist': 'Hiwalay na inahin',
            'Gestation care routine': 'Alaga sa buntis',
            'ACTIVE SOWS': 'AKTIBONG INAHIN',
            'Active sows': 'Aktibong inahin',
            'Current herd records': 'Kasalukuyang kawan',
            'UPCOMING FARROWING': 'MANGANGANAK',
            'Upcoming farrowing': 'Manganganak',
            'Latest relevant records': 'Pinakabagong tala',
            'UPCOMING CARE': 'PAPARATING NA ALAGA',
            'Incomplete activities': 'Hindi pa tapos',
            'OVERDUE CARE': 'LAMPAS NA ALAGA',
            'Nothing overdue': 'Walang lampas',
            'GESTATION': 'PAGBUBUNTIS',
            'View schedule': 'Iskedyul',
            'CARE AGENDA': 'GAWAIN SA ALAGA',
            'Coming up': 'Paparating',
            'View care': 'Tingnan',
            'No upcoming care scheduled.': 'Walang naka-iskedyul.',
            'Schedule an activity': 'Mag-iskedyul',
            'Add sow': '+ Inahin',
            '+ Add sow': '+ Inahin',
            'Schedule care': '+ Alaga',
            '+ Schedule care': '+ Alaga',

            'View details': 'Detalye',
            'Delete permanently': 'Burahin',
            'SHORTCUTS': 'SHORTCUTS',
            'Quick actions': 'Mabilisang Gawain',
            'Add a sow': '+ Inahin',
            'Create a herd record': 'Bagong inahin',
            'Record breeding': '+ Pagpapalahi',
            'Calculate farrowing': 'Petsa ng panganganak',
            'Plan the next activity': 'Susunod na gawain',
            'Open schedule': 'Iskedyul',
            'Review gestation dates': 'Petsa ng pagbubuntis',

            'HERD RECORDS': 'TALAAN NG KAWAN',
            'Sow management': 'Mga Inahin',
            'Know your herd, track profile photos, and keep every record current.': 'Subaybayan ang kawan at larawan.',
            'In active herd': 'Aktibo ngayon',
            'GESTATING / BRED': 'BUNTIS / PINALAHIAN',
            'With breeding records': 'May tala ng pagpapalahi',
            'NEEDS ATTENTION': 'KAILANGAN NG TINGIN',
            'All healthy': 'Lahat malusog',
            'ARCHIVED': 'Naka-archive',
            'Historical records': 'Lumang tala',
            'Search by sow name, tag number, or notes...': 'Hanapin ang pangalan, tag, o tala...',
            'All statuses': 'Lahat',
            'Change photo': 'Palitan',
            '+ Breed': '+ Ipalahi',
            'Healthy': 'Malusog',
            'Breeding': 'Pinapalahian',
            'Gestating': 'Buntis',
            'Isolated': 'Nakahiwalay',

            'BREEDING HISTORY': 'PAGPAPALAHI',
            'Breeding Records': 'Pagpapalahi',
            'Every breeding stays in history; 114-day expected farrowing is tracked automatically.': 'Awtomatikong 114 araw ang bilang sa panganganak.',
            'TOTAL BREEDINGS': 'KABUUANG PAGPAPALAHI',
            'Recorded matings': 'Naitala',
            'ACTIVE GESTATION': 'BUNTIS NGAYON',
            'Awaiting farrowing': 'Naghihintay manganak',
            'DUE WITHIN 14 DAYS': 'SA LOOB NG 14 ARAW',
            'Prepare farrowing pen': 'Ihanda ang kulungan',
            'Search sow name, tag number, or notes...': 'Hanapin ang pangalan, tag, o tala...',
            'BREEDING DATE': 'PETSA NG PAGPAPALAHI',
            'EXPECTED FARROWING': 'INAASAHANG PANGANGANAK',
            'View sow': 'Tingnan',
            'Edit record': 'I-edit',
            'Add breeding': '+ Pagpapalahi',
            '+ Add breeding': '+ Pagpapalahi',

            'HERD HEALTH & ROUTINE': 'KALUSUGAN AT ALAGA',
            'Care Activities': 'Pag-aalaga',
            'Track vaccinations, deworming, checkups, and daily care across your sows.': 'Bakuna, purga, checkup, at araw-araw na alaga.',
            'UPCOMING': 'PAPARATING',
            'Scheduled care': 'Naka-iskedyul',
            'OVERDUE': 'LAMPAS NA',
            'All caught up': 'Ayos lahat',
            'COMPLETED': 'TAPOS NA',
            'Finished records': 'Tapos na',
            'Search sow name, tag number, or activity type...': 'Hanapin ang inahin, tag, o gawain...',
            'No care activities scheduled yet': 'Walang naka-iskedyul na alaga',
            'Schedule vaccinations, iron shots, or health checkups for your sows.': 'Mag-iskedyul ng bakuna, iron, o checkup.',
            '+ Schedule care activity': '+ Mag-iskedyul',

            '114-DAY SCHEDULE & FARM PLANNER': '114-ARAW NA ISKEDYUL',
            'Gestation & Farm Calendar': 'Kalendaryo ng Bukid',
            'Browse expected farrowing dates, scheduled care, and add custom notes to any calendar date.': 'Tingnan ang panganganak, alaga, at tala sa petsa.',
            'Today': 'Ngayon',
            'TODAY': 'NGAYON',
            'Farrowing': 'Manganganak',
            'Care': 'Alaga',
            'Date Note': 'Tala sa Petsa',
            'No events or notes on this date.': 'Walang tala sa petsang ito.',
            'Title (optional)': 'Pamagat (opsyonal)',
            'e.g., Check heat, Feed delivery, Pen prep': 'hal., Paglalandi, Feeds, Kulungan',
            'Note': 'Tala',
            'Write farm, breeding, or reminder notes for this date...': 'Maglagay ng tala o paalala...',
            'Save date note': 'I-save ang tala'
        },
        ceb: {
            'Smart piggery management': 'Maalamong pagdumala sa baboyan',
            'Dashboard': 'Home',
            'Sows': 'Mga Anay',
            'Breeding records': 'Pagpaliwat',
            'Care activities': 'Pag-atiman',
            'Gestation schedule': 'Iskedyul',
            'Sign out': 'Gawas',
            '← Back to dashboard': '← Balik',
            'Save profile changes': 'I-save',
            'Dark mode': 'Ngitngit',
            'Light mode': 'Hayag',
            'SowSure supports farm record-keeping and does not replace veterinary advice.': 'Giya lang sa rekord sa umahan; dili puli sa tambag sa beterinaryo.',

            'Account & Farm': 'Account ug Umahan',
            'Profile settings': 'Profile',
            'Manage your farm identity, profile photo, and language preference.': 'Dumalahon ang umahan, photo, ug pinulongan.',
            'Editable Details': 'Impormasyon',
            'Farm & account profile': 'Profile sa Umahan',
            'Full name': 'Tibuok ngalan',
            'Farm name': 'Ngalan sa umahan',
            'Username': 'Username',
            'Phone number': 'Telepono',
            'Language': 'Pinulongan',
            'Active Sows': 'Aktibong Anay',
            'Handle': 'Username',
            'Account email': 'Email',
            'Member since': 'Miyembro sukad',
            'Timezone': 'Timezone',
            'Change & resize photo': 'Ilisi ang photo',
            'Upload & resize photo': 'Pag-upload og photo',
            'Resize & crop profile photo': 'I-crop ang photo',
            'Drag to reposition and use the slider to zoom.': 'I-drag ug i-zoom ang hulagway.',
            'Zoom': 'Zoom',
            'Cancel': 'Kansela',
            'Apply & upload (400×400)': 'I-save (400×400)',
            'You can use this username to sign in.': 'Magamit sa pag-sign in.',
            'Optional contact number linked to your account.': 'Opsyonal nga numero.',
            'Choose English, Tagalog, or Bisaya for your workspace interface and SowSure AI.': 'Pilia ang pinulongan sa app ug AI.',
            'Email address and password credentials are secured through Supabase Auth.': 'Protektado sa Supabase Auth.',

            'SOWSURE AI COPILOT': 'AI COPILOT',
            'Live Herd Connected': 'Konektado',
            'Open Full Workspace →': 'Ablihi ang AI →',
            'Ask SowSure AI anything in English, Tagalog, or Bisaya...': 'Pangutana sa English, Tagalog, o Bisaya...',
            'Ask AI ➤': 'Pangutana ➤',
            'Daily farm briefing': 'Taho karon',
            '114-day farrowing prep': '114-ka-adlaw nga prep',
            'Isolated sow checklist': 'Gilain nga anay',
            'Gestation care routine': 'Atiman sa mabdos',
            'ACTIVE SOWS': 'AKTIBONG ANAY',
            'Active sows': 'Aktibong anay',
            'Current herd records': 'Kasamtangang panon',
            'UPCOMING FARROWING': 'MANGANAK',
            'Upcoming farrowing': 'Manganak',
            'Latest relevant records': 'Pinakabag-ong rekord',
            'UPCOMING CARE': 'UMAABOT NGA ATIMAN',
            'Incomplete activities': 'Wala pa mahuman',
            'OVERDUE CARE': 'LAPAS NA NGA ATIMAN',
            'Nothing overdue': 'Walay lapas',
            'GESTATION': 'PAGMABDOS',
            'View schedule': 'Iskedyul',
            'CARE AGENDA': 'BULUHATON SA ATIMAN',
            'Coming up': 'Umaabot',
            'View care': 'Tan-awa',
            'No upcoming care scheduled.': 'Walay naka-iskedyul.',
            'Schedule an activity': 'Pag-iskedyul',
            'Add sow': '+ Anay',
            '+ Add sow': '+ Anay',
            'Schedule care': '+ Atiman',
            '+ Schedule care': '+ Atiman',

            'View details': 'Detalye',
            'Delete permanently': 'Papasa',
            'SHORTCUTS': 'SHORTCUTS',
            'Quick actions': 'Dali nga Buhaton',
            'Add a sow': '+ Anay',
            'Create a herd record': 'Bag-ong anay',
            'Record breeding': '+ Pagpaliwat',
            'Calculate farrowing': 'Petsa sa pagpanganak',
            'Plan the next activity': 'Sunod nga buluhaton',
            'Open schedule': 'Iskedyul',
            'Review gestation dates': 'Petsa sa pagmabdos',

            'HERD RECORDS': 'REKORD SA PANON',
            'Sow management': 'Mga Anay',
            'Know your herd, track profile photos, and keep every record current.': 'Subaya ang panon ug hulagway.',
            'In active herd': 'Aktibo karon',
            'GESTATING / BRED': 'MABDOS / GIPALIWATAN',
            'With breeding records': 'May rekord sa pagpaliwat',
            'NEEDS ATTENTION': 'KINAHANGLAN TINGNON',
            'All healthy': 'Himsog tanan',
            'ARCHIVED': 'Gi-archive',
            'Historical records': 'Daang rekord',
            'Search by sow name, tag number, or notes...': 'Pangita sa ngalan, tag, o nota...',
            'All statuses': 'Tanan',
            'Change photo': 'Ilisi',
            '+ Breed': '+ Paliwati',
            'Healthy': 'Himsog',
            'Breeding': 'Gipaliwatan',
            'Gestating': 'Mabdos',
            'Isolated': 'Gilain',

            'BREEDING HISTORY': 'PAGPALIWAT',
            'Breeding Records': 'Pagpaliwat',
            'Every breeding stays in history; 114-day expected farrowing is tracked automatically.': 'Awtomatikong 114 ka adlaw ang pagpanganak.',
            'TOTAL BREEDINGS': 'KINATIBUK-ANG PAGPALIWAT',
            'Recorded matings': 'Narekord',
            'ACTIVE GESTATION': 'MABDOS KARON',
            'Awaiting farrowing': 'Naghulat manganak',
            'DUE WITHIN 14 DAYS': 'SULOD SA 14 KA ADLAW',
            'Prepare farrowing pen': 'Andama ang tangkal',
            'Search sow name, tag number, or notes...': 'Pangita sa ngalan, tag, o nota...',
            'BREEDING DATE': 'PETSA SA PAGPALIWAT',
            'EXPECTED FARROWING': 'GIPAABOT NGA PAGPANGANAK',
            'View sow': 'Tan-awa',
            'Edit record': 'I-edit',
            'Add breeding': '+ Pagpaliwat',
            '+ Add breeding': '+ Pagpaliwat',

            'HERD HEALTH & ROUTINE': 'PANGLAWAS UG ATIMAN',
            'Care Activities': 'Pag-atiman',
            'Track vaccinations, deworming, checkups, and daily care across your sows.': 'Bakuna, purga, checkup, ug adlaw-adlaw nga atiman.',
            'UPCOMING': 'UMAABOT',
            'Scheduled care': 'Naka-iskedyul',
            'OVERDUE': 'LAPAS NA',
            'All caught up': 'Sakto tanan',
            'COMPLETED': 'NAHUMAN NA',
            'Finished records': 'Nahuman na',
            'Search sow name, tag number, or activity type...': 'Pangita sa anay, tag, o buluhaton...',
            'No care activities scheduled yet': 'Walay naka-iskedyul nga atiman',
            'Schedule vaccinations, iron shots, or health checkups for your sows.': 'Pag-iskedyul og bakuna, iron, o checkup.',
            '+ Schedule care activity': '+ Pag-iskedyul',

            '114-DAY SCHEDULE & FARM PLANNER': '114-KA-ADLAW NGA ISKEDYUL',
            'Gestation & Farm Calendar': 'Kalendaryo sa Umahan',
            'Browse expected farrowing dates, scheduled care, and add custom notes to any calendar date.': 'Tan-awa ang pagpanganak, atiman, at nota sa petsa.',
            'Today': 'Karon',
            'TODAY': 'KARON',
            'Farrowing': 'Manganak',
            'Care': 'Atiman',
            'Date Note': 'Nota sa Petsa',
            'No events or notes on this date.': 'Walay nota niining petsaha.',
            'Title (optional)': 'Titulo (opsyonal)',
            'e.g., Check heat, Feed delivery, Pen prep': 'pananglitan, Pag-ulag, Feeds, Tangkal',
            'Note': 'Nota',
            'Write farm, breeding, or reminder notes for this date...': 'Isulat ang nota o pahinumdom...',
            'Save date note': 'I-save ang nota'
        }
    };

    const map = dict[lang];
    if (!map) return;

    function translateDynamic(text) {
        if (map[text]) return map[text];

        const lowerKey = Object.keys(map).find(k => k.toLowerCase() === text.toLowerCase());
        if (lowerKey) return map[lowerKey];

        if (lang === 'tl') {
            if (/^Good morning,\s*(.+)$/i.test(text)) return text.replace(/^Good morning,/i, 'Magandang umaga,');
            if (/^Good afternoon,\s*(.+)$/i.test(text)) return text.replace(/^Good afternoon,/i, 'Magandang hapon,');
            if (/^Good evening,\s*(.+)$/i.test(text)) return text.replace(/^Good evening,/i, 'Magandang gabi,');
            if (/^(\d+)\s+days away$/i.test(text)) return text.replace(/(\d+)\s+days away/i, '$1 araw na lang');
            if (/^(\d+)\s+days left$/i.test(text)) return text.replace(/(\d+)\s+days left/i, '$1 araw natitira');
            if (/^Day\s+(\d+)\s+of\s+114$/i.test(text)) return text.replace(/^Day\s+(\d+)\s+of\s+114$/i, 'Araw $1/114');
            if (/^(\d+)%\s+complete$/i.test(text)) return text.replace(/^(\d+)%\s+complete$/i, '$1% tapos');
            if (/^Farrows\s+(.+)$/i.test(text)) return text.replace(/^Farrows\s+/i, 'Manganak ');
            if (/^Added\s+(.+)$/i.test(text)) return text.replace(/^Added\s+/i, 'Nadagdag ');
            if (/^Tag\s+(.+)$/i.test(text)) return text.replace(/^Tag\s+/i, 'Tag #');
            if (/^Active\s*\((\d+)\)$/i.test(text)) return text.replace(/^Active/i, 'Aktibo');
            if (/^Archived\s*\((\d+)\)$/i.test(text)) return text.replace(/^Archived/i, 'Archive');
            if (/^All\s*\((\d+)\)$/i.test(text)) return text.replace(/^All/i, 'Lahat');
            if (/^Gestating\s*\((\d+)\)$/i.test(text)) return text.replace(/^Gestating/i, 'Buntis');
            if (/^Due Soon\s*\((\d+)\)$/i.test(text)) return text.replace(/^Due Soon/i, 'Malapit');
            if (/^Upcoming\s*\((\d+)\)$/i.test(text)) return text.replace(/^Upcoming/i, 'Paparating');
            if (/^Overdue\s*\((\d+)\)$/i.test(text)) return text.replace(/^Overdue/i, 'Lampas');
            if (/^Completed\s*\((\d+)\)$/i.test(text)) return text.replace(/^Completed/i, 'Tapos');
            if (/^Add note for\s+(.+)$/i.test(text)) return text.replace(/^Add note for\s+/i, 'Tala para sa ');
            if (text.includes('Here is what needs your attention.')) {
                return text.replace('Here is what needs your attention.', 'Narito ang kailangan mong tingnan.');
            }
        }

        if (lang === 'ceb') {
            if (/^Good morning,\s*(.+)$/i.test(text)) return text.replace(/^Good morning,/i, 'Maayong buntag,');
            if (/^Good afternoon,\s*(.+)$/i.test(text)) return text.replace(/^Good afternoon,/i, 'Maayong hapon,');
            if (/^Good evening,\s*(.+)$/i.test(text)) return text.replace(/^Good evening,/i, 'Maayong gabii,');
            if (/^(\d+)\s+days away$/i.test(text)) return text.replace(/(\d+)\s+days away/i, '$1 ka adlaw na lang');
            if (/^(\d+)\s+days left$/i.test(text)) return text.replace(/(\d+)\s+days left/i, '$1 ka adlaw nabilin');
            if (/^Day\s+(\d+)\s+of\s+114$/i.test(text)) return text.replace(/^Day\s+(\d+)\s+of\s+114$/i, 'Adlaw $1/114');
            if (/^(\d+)%\s+complete$/i.test(text)) return text.replace(/^(\d+)%\s+complete$/i, '$1% nahuman');
            if (/^Farrows\s+(.+)$/i.test(text)) return text.replace(/^Farrows\s+/i, 'Manganak ');
            if (/^Added\s+(.+)$/i.test(text)) return text.replace(/^Added\s+/i, 'Nadugang ');
            if (/^Tag\s+(.+)$/i.test(text)) return text.replace(/^Tag\s+/i, 'Tag #');
            if (/^Active\s*\((\d+)\)$/i.test(text)) return text.replace(/^Active/i, 'Aktibo');
            if (/^Archived\s*\((\d+)\)$/i.test(text)) return text.replace(/^Archived/i, 'Archive');
            if (/^All\s*\((\d+)\)$/i.test(text)) return text.replace(/^All/i, 'Tanan');
            if (/^Gestating\s*\((\d+)\)$/i.test(text)) return text.replace(/^Gestating/i, 'Mabdos');
            if (/^Due Soon\s*\((\d+)\)$/i.test(text)) return text.replace(/^Due Soon/i, 'Hapit');
            if (/^Upcoming\s*\((\d+)\)$/i.test(text)) return text.replace(/^Upcoming/i, 'Umaabot');
            if (/^Overdue\s*\((\d+)\)$/i.test(text)) return text.replace(/^Overdue/i, 'Lapas');
            if (/^Completed\s*\((\d+)\)$/i.test(text)) return text.replace(/^Completed/i, 'Nahuman');
            if (/^Add note for\s+(.+)$/i.test(text)) return text.replace(/^Add note for\s+/i, 'Nota para sa ');
            if (text.includes('Here is what needs your attention.')) {
                return text.replace('Here is what needs your attention.', 'Ania ang angay nimong tan-awon.');
            }
        }

        return null;
    }

    function translateNode(root) {
        if (!root) return;
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
        let node;
        while ((node = walker.nextNode())) {
            const parentEl = node.parentElement;
            if (!parentEl || parentEl.dataset.i18nTextDone === '1') continue;
            const tag = parentEl.tagName;
            if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'TEXTAREA') continue;

            const raw = node.nodeValue;
            const trimmed = raw ? raw.trim() : '';
            if (!trimmed) continue;

            const translated = translateDynamic(trimmed);
            if (translated && translated !== trimmed) {
                node.nodeValue = raw.replace(trimmed, translated);
                parentEl.dataset.i18nTextDone = '1';
            }
        }
    }

    function translateAttributes(root) {
        if (!root || !root.querySelectorAll) return;
        root.querySelectorAll('[placeholder], [title], [aria-label]').forEach(function (el) {
            if (el.dataset.i18nAttrDone === '1') return;
            let changed = false;
            ['placeholder', 'title', 'aria-label'].forEach(function (attr) {
                const val = el.getAttribute(attr);
                if (!val) return;
                const translated = translateDynamic(val.trim());
                if (translated && translated !== val.trim()) {
                    el.setAttribute(attr, translated);
                    changed = true;
                }
            });
            if (changed) {
                el.dataset.i18nAttrDone = '1';
            }
        });
    }

    function runTranslation(root) {
        translateNode(root);
        translateAttributes(root);
    }

    function initObserver() {
        runTranslation(document.body);
        const observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                m.addedNodes.forEach(function (added) {
                    if (added.nodeType === Node.ELEMENT_NODE) {
                        runTranslation(added);
                    } else if (added.nodeType === Node.TEXT_NODE && added.parentElement) {
                        translateNode(added.parentElement);
                    }
                });
            });
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initObserver);
    } else {
        initObserver();
    }
})();