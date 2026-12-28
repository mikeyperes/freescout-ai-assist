// AI Assist — menu.
            if (!document.getElementById('hbt-submenu-style')) {
                var s = document.createElement('style');
                s.id = 'hbt-submenu-style';
                s.textContent = '.dropdown-submenu{position:relative!important;}'
                    + '.dropdown-submenu>.dropdown-menu{top:0;left:100%;margin-top:-6px;border-radius:4px;display:none;}'
                    + '.dropdown-submenu:hover>.dropdown-menu{display:block;}'
                    + '.dropdown-submenu>a:after{content:"\\25B6";float:right;margin-top:1px;font-size:10px;color:var(--hc-muted);}';
                document.head.appendChild(s);
            }
