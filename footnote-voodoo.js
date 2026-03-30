// this script requires jQuery
jQuery(document).ready(function() {
    Footnotes.setup();
});

var Footnotes = {
    footnotetimeout: false,
    isMobile: ('ontouchstart' in window || navigator.maxTouchPoints > 0),
    activeFootnote: null,

    setup: function() {
        var footnotelinks = jQuery("a[class='fn-ref-mark']");

        footnotelinks.off('mouseover mouseout click touchstart');

        if (Footnotes.isMobile) {
            // Mobile: tap to toggle open/close
            footnotelinks.on('touchstart', function(e) {
                e.preventDefault(); // prevent ghost click and page scroll
                var id = Footnotes._getIdFromLink(this);
                if (Footnotes.activeFootnote === id && jQuery('#footnotediv').length) {
                    Footnotes._closeFootnote();
                } else {
                    Footnotes._openFootnote(this, id);
                }
            });

            // Close popup when tapping outside it
            jQuery(document).on('touchstart.footnotes', function(e) {
                if (!jQuery(e.target).closest('#footnotediv, a.fn-ref-mark').length) {
                    Footnotes._closeFootnote();
                }
            });

        } else {
            // Desktop: mouseover to show, mouseout to hide
            footnotelinks.on('mouseover', function() {
                var id = Footnotes._getIdFromLink(this);
                Footnotes.footnoteover(this, id);
            });
            footnotelinks.on('mouseout', Footnotes.footnoteoout);

            // Desktop: click should show popup, NOT follow the anchor href
            footnotelinks.on('click', function(e) {
                e.preventDefault();
                var id = Footnotes._getIdFromLink(this);
                Footnotes.footnoteover(this, id);
            });
        }
    },

    _getIdFromLink: function(el) {
        var hash = el.href.split('#');
        var id = hash.pop();
        return decodeURI(id);
    },

    _openFootnote: function(el, id) {
        clearTimeout(Footnotes.footnotetimeout);
        jQuery('#footnotediv').stop();
        jQuery('#footnotediv').remove();

        Footnotes.activeFootnote = id;

        var position = jQuery(el).offset();

        var div = jQuery(document.createElement('div'));
        div.attr('id', 'footnotediv');

        if (!Footnotes.isMobile) {
            div.on('mouseover', Footnotes.divover);
            div.on('mouseout', Footnotes.footnoteoout);
        }

        var elContent = document.getElementById(id);
        if (!elContent) return;
        div.html(jQuery(elContent).html());

        jQuery(document.body).append(div);

        var winWidth = jQuery(window).width();

        if (Footnotes.isMobile) {
            // Mobile layout: fixed width capped at 70vw, no horizontal overflow
            var popupWidth = Math.min(Math.floor(winWidth * 0.70), 400);
            var flowy = (div.height() > 150) ? 'auto' : 'hidden';

            div.css({
                position: 'fixed',
                overflow: flowy,
                overflowX: 'hidden',
                width: popupWidth + 'px',
                maxWidth: '70vw',
                maxHeight: '50vh',
                opacity: '1.0',
                left: '50%',
                transform: 'translateX(-50%)',
                top: '80px',   // safe distance from top of viewport
                zIndex: 99
            });

        } else {
            // Desktop layout (original logic preserved + Chrome opacity fix)
            var width = (div.width() > 400) ? '400px' : '';
            var flowy, height;
            if (div.height() > 110) {
                height = '150px';
                flowy = 'auto';
            } else {
                height = '';
                flowy = 'hidden';
            }

            var opaq = (/chrome/.test(navigator.userAgent.toLowerCase())) ? '1.0' : '0.85';

            div.css({
                position: 'absolute',
                overflow: flowy,
                width: width,
                height: height,
                opacity: opaq
            });

            // Prevent popup from going off-screen right or bottom
            var left = position.left;
            var effectiveWidth = (width === '') ? div.width() : 400;
            if (left + effectiveWidth + 30 > winWidth + jQuery(window).scrollLeft()) {
                left = winWidth - effectiveWidth - 60 + jQuery(window).scrollLeft();
            }
            if (left < jQuery(window).scrollLeft()) {
                left = jQuery(window).scrollLeft() + 5;
            }
            var top = position.top + 20;
            if (top + div.height() > jQuery(window).height() + jQuery(window).scrollTop()) {
                top = position.top - div.height() - 15;
            }
            div.css({ left: left, top: top });
        }
    },

    footnoteover: function(el, id) {
        Footnotes._openFootnote(el, id);
    },

    _closeFootnote: function() {
        Footnotes.activeFootnote = null;
        jQuery('#footnotediv').remove();
    },

    footnoteoout: function() {
        Footnotes.footnotetimeout = setTimeout(function() {
            jQuery('#footnotediv').animate({
                opacity: 0
            }, 600, function() {
                jQuery('#footnotediv').remove();
                Footnotes.activeFootnote = null;
            });
        }, 100);
    },

    divover: function() {
        clearTimeout(Footnotes.footnotetimeout);
        jQuery('#footnotediv').stop();
        jQuery('#footnotediv').css({ opacity: 1.0 });
    }
};
