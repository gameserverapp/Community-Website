window.$ = window.jQuery = require('jquery');
var bootstrap = require('bootstrap'),
    owlCarousel = require('./../vendor/owl.carousel/owl-carousel/owl.carousel.js'),
    flot = require('flot'),
    EasyMDE = require('easymde');

require('flot/jquery.flot.time.js');
require('flot/excanvas.js');
require('./../vendor/flot/flot.orderBars.js');
require('./../vendor/flot/flot.tooltip.js');

$(document).ready(function() {

    var $root = $('html, body');
    var ancloc = window.location.hash;

    if( !ancloc ) {
        return;
    }

    $root.animate({
        scrollTop: ( $(ancloc).offset().top - 100 )
    }, 500, function () {
        window.location.hash = href;
    });
    return false;
});

$(window).on('load', function () {
    $(window).on('resize', tabsToSelect);

    $(window).trigger('resize');
});

$(document).ready(function () {

    $(document).scroll(debounce(function (event) {
        var navbar = $('.navbar-fixed-top');

        var docTop = $(document).scrollTop();
        //var bannerHeight = $('.container-fluid.banner').height();
        var navHeight = navbar.height();

        if(docTop > (/*bannerHeight -*/ navHeight )) {
            navbar.addClass('passed-banner');
        } else {
            navbar.removeClass('passed-banner');
        }
    }, 5));

    // $('.navbar a.dashboard').on('mouseenter',function(){
    //     if( !$(this).parent().hasClass('open') ) {
    //         $(this).trigger('click');
    //     }
    // });

    // $('.navbar a.dashboard').click(function(){
    //     location.href = this.href;
    // });

    $(document).trigger('scroll');

    $('nav .navbar-toggle').click(function(){
        if ($('body').width() >= 768) {
            $('body').removeClass('fixed');
            return;
        }

        if( $('body.fixed').length ) {
            $('body').removeClass('fixed');
        } else {
            setTimeout(function(){
                $('body').addClass('fixed');
            }, 200);
        }
    });

    if ($('.flash.alert').length) {
        var alert = $('.flash.alert');

        alert.animate({top: '60px'}, 500);

        if (alert.hasClass('alert-dismissible')) {
            setTimeout(function () {
                alert.animate({top: '-100px'}, 200);
            }, 8000);
        }
    }


    if ($('.collection-filters').length) {
        
        $('#collection-search').on('keyup', function () {
            collectionChildFilter();
        });

        $('#collection-filter').on('change', function () {
            collectionChildFilter();
        });
    }

    if ($('#homeslider').length) {
        $("#homeslider").owlCarousel({
            singleItem: true,
            autoPlay: 8000,
            stopOnHover: true,
            mouseDrag: false,
            touchDrag: false,
            transitionStyle: "fade",
            dots: false
        });
    }

    if ($('#serverSlider').length) {
        $("#serverSlider").owlCarousel({
            items: 3,
            autoPlay: 4000,
            stopOnHover: true,
            mouseDrag: false,
            touchDrag: false,
            itemsDesktop: false, //5 items between 1000px and 901px
            itemsDesktopSmall: [1500, 2], // betweem 900px and 601px
            itemsTablet: [767, 1], //2 items between 600 and 0
            dots: false
        });
    }

    if ($('.review-carousel').length) {

        $('.review-carousel').each(function() {
            var count = $(this).data('count') || 3;

            $(this).owlCarousel({
                items: count,
                autoPlay: 4000,
                stopOnHover: true,
                mouseDrag: false,
                touchDrag: false,
                itemsDesktop: false, //5 items between 1000px and 901px
                itemsDesktopSmall: [1500, 2], // betweem 900px and 601px
                itemsTablet: [767, 1], //2 items between 600 and 0
                dots: false
            });
        });

    }

    if ($('#featureslider').length) {
        $("#featureslider").owlCarousel({
            singleItem: true,
            autoPlay: 8000,
            stopOnHover: true,
            mouseDrag: false,
            touchDrag: false,
            transitionStyle: "fade",
            dots: false
        });
    }

    if ($('#streamcarousel').length) {
        if ($('#streamcarousel > div').length > 1) {
            $("#streamcarousel").owlCarousel({
                items: 2,
                mouseDrag: false,
                touchDrag: false,
                itemsDesktop: false, //5 items between 1000px and 901px
                itemsDesktopSmall: [991, 1], // betweem 900px and 601px
                itemsTablet: [600, 1], //2 items between 600 and 0
                itemsMobile: false
            });
        } else {
            if ($('#streamcarousel > div.item').length == 1) {
                $('#streamcarousel .item').addClass('one-stream');
            }
        }

    }

    if( $('.inspector input[name=search_type]').length ){
        $('.inspector input[name=search_type]').change(function(){
            $('.searchFilters.show').removeClass('show');
            $('#' + $(this).val() + 'Search').addClass('show');
        });
    }


    if ($('.local-time').length) {
        $(".local-time").each(function(){
            var elm = $(this);
            var time = elm.data('time');

            var date = new Date(time);

            var localDate = date.toLocaleString();

            localDate = localDate.substring(0, localDate.length-3);

            elm.html(localDate);
        });
    }


    if ($('.slider').length) {
        $(".slider").owlCarousel({
            singleItem: true,
            lazyLoad: true,
            autoPlay: 5000,
            stopOnHover: true,
            mouseDrag: false,
            touchDrag: false
        });
    }

    if ($('#scrolldown').length) {
        $("#scrolldown").click(function (e) {
            e.preventDefault();

            var banner = $('.banner').height();

            $('html, body').animate({scrollTop: banner}, 500);
        });
    }

    if($(".simplemde").length) {
        if ($('body').width() <= 499) {
            return;
        }
        var simplemde = new EasyMDE({
            toolbar: ["bold", "italic", "|", "unordered-list", "ordered-list", "|", "link", "image", "|", "quote"],
            spellChecker: false,
            status: false,
            autoDownloadFontAwesome: false,
            element: $(".simplemde")[0]
        });
    }

    if($('.calendar-js').length) {
        $('.calendar-js').fullCalendar({
            timeZone: 'local',
            events: {
                url: '/calendar/feed',
                cache: true
            },
            firstDay: 1,
            weekNumbers: 1
        });
    }


    if($(".markdown-content").length) {
        $(".markdown-content a").each(function(){
            $(this).attr('target', '_blank');
        });
    }

    if($('.stat_canvas').length) {
        $('.stat_canvas').each(function () {

            var thisElm = $(this);

            if(
                $(this).data('route')
            ) {
                $.get({
                    url: $(this).data('route'),
                    data: 'value=' + $(this).data('value'),
                    success: function(data) {
                        thisElm.data('data', data.data);
                        thisElm.data('options', data.options);

                        parsePlot(thisElm);
                    }
                });
            }

            if($(this).data('data')) {
                parsePlot($(this));
            }
        });
    }

    if($(".server-block").length) {
        $(".server-block").each(function(i, elm) {

            var id = $(elm).data('id');

            if(
                id == undefined ||
                $(elm).hasClass('loaded')
            ) {
                return;
            }

            $.get({
                url: '/server/' + $(elm).data('id'),
                success: function(data, textStatus, xhr) {
                    $('.server-block-' + id).replaceWith(data);
                }
            }).fail(function(data) {
                console.log('failed');
            });
        });
    }
});

function debounce(fn, delay) {
    var timer = null;
    return function () {
        var context = this, args = arguments;
        clearTimeout(timer);
        timer = setTimeout(function () {
            fn.apply(context, args);
        }, delay);
    };
}

function weekendAreas(axes) {

    var markings = [],
        d = new Date(axes.xaxis.min);

    // go to the first Saturday

    d.setUTCDate(d.getUTCDate() - ((d.getUTCDay() + 1) % 7))
    d.setUTCSeconds(0);
    d.setUTCMinutes(0);
    d.setUTCHours(0);

    var i = d.getTime();

    // when we don't set yaxis, the rectangle automatically
    // extends to infinity upwards and downwards

    do {
        markings.push({xaxis: {from: i, to: i + 2 * 24 * 60 * 60 * 1000}});
        i += 7 * 24 * 60 * 60 * 1000;
    } while (i < axes.xaxis.max);

    return markings;
}

function tabsToSelect() {
    if ($('body').width() >= 768) {
        return;
    }

    if ($('.banner-layout .banner.navigation .navigation .nav-tabs').length) {
        var navigation = $('.banner-layout .banner.navigation .navigation');
        var tabs = $('.nav-tabs > li', navigation);

        if ($('#select-nav select', navigation).length) {
            return false; //script already did its job
        }

        if( tabs.length == 1 ) {
            return false;
        }

        $('#select-nav', navigation).append('<select></select>');

        var select = $('#select-nav select', navigation);

        var active = false;
        tabs.each(function () {
            var href = $('a', this).attr('href');
            var content = String($('a', this).text()).trim();

            if (!$(this).hasClass('active')) {
                select.append('<option value="' + href + '">' + content + '</option>');
            } else {
                select.append('<option disabled selected value="' + href + '">' + content + '</option>');
                active = true;
            }
        });

        if( !active ) {
            select.prepend('<option selected> - Navigation - </option>');
        }

        select.change(function () {
            window.location = $('option:selected', this).val()
        });

    }
}

function parsePlot(elm) {

    if (elm.height() == 0) {
        elm.height('250px');
    }

    $.plot(elm,
        elm.data('data'),
        elm.data('options')
    );
}

function collectionChildFilter() {

    var hasSearch = false;
    var hasFilter = false;

    var search = $('#collection-search').val().toLocaleLowerCase();
    var filter = $('#collection-filter option:selected').val();

    if(search.length) {
        hasSearch = true;
    }

    if(
        filter.length &&
        filter !== ''
    ) {
        hasFilter = true;
    }

    $('.collection-option').each(function(i, elm) {

        var shouldDisplay = true;
        elm = $(elm);

        var labels = elm.data('label');

        if (!Array.isArray(labels)) {
            labels = [String(labels)];
        }

        if (hasFilter) {
            var match = labels.some(function(l) {
                return String(l) === String(filter);
            });

            if (!match) {
                shouldDisplay = false;
            }
        }

        if(
            shouldDisplay && hasSearch &&
            $('.js-collection-option-title', elm).text().toLocaleLowerCase().indexOf(search) === -1 &&
            $('.js-collection-option-description', elm).text().toLocaleLowerCase().indexOf(search) === -1
        ) {
            shouldDisplay = false;
        }

        var target = elm.closest('.collection-option-parent');

        if(shouldDisplay) {
            target.show();
        } else {
            target.hide();
        }
    });
}

$(document).on('click', '[data-disabled-link="1"]', function (event) {
    event.preventDefault();
});

$(document).on('click', '[data-post-form]', function (event) {
    event.preventDefault();

    if (this.dataset.submitting) {
        return;
    }

    this.dataset.submitting = '1';

    if (this.parentElement) {
        this.parentElement.classList.add('disabled');
    }

    var form = document.getElementById(this.dataset.postForm);
    if (form) {
        form.submit();
    }
});

$(document).on('change', '[data-auto-submit="1"]', function () {
    if (this.form) {
        this.form.submit();
    }
});

$(document).on('change', '[data-navigate-on-change="1"]', function () {
    if (this.value) {
        window.location.href = this.value;
    }
});

$(document).on('change', '[data-quantity-url]', function () {
    var quantity = parseInt(this.value, 10);
    if (!isNaN(quantity) && this.dataset.quantityUrl) {
        window.location.href = this.dataset.quantityUrl + '?quantity=' + quantity;
    }
});

$(document).on('click', '[data-submit-form]', function () {
    var form = document.getElementById(this.dataset.submitForm);
    if (form) {
        $(form).submit();
    }
});

$(document).on('click', '[data-ga-event]', function () {
    if (typeof window.ga === 'function' && this.dataset.gaEvent) {
        var parts = this.dataset.gaEvent.split('|');
        if (parts.length >= 3) {
            window.ga('send', 'event', parts[0], parts[1], parts[2]);
        }
    }
});