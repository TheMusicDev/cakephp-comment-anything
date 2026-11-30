// Times how long the form was open, and opens a reply form under its comment.
// Without this the Reply link leads to a page with the form.
(function () {
    var opened = Date.now();
    var main = document.querySelector('.ca-form');
    var fresh = document.querySelector('.ca-new');

    // One form at a time: the "new comment" one steps aside for a reply.
    function showFresh(show) {
        if (fresh) {
            fresh.hidden = !show;
        }
    }

    document.addEventListener('submit', function (event) {
        var field = event.target.matches('.ca-form') && event.target.querySelector('[name="seconds"]');
        if (field) {
            field.value = String(Math.round((Date.now() - opened) / 1000));
        }
    });

    document.addEventListener('click', function (event) {
        var link = event.target.closest('a.ca-reply');
        if (link && main && event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey) {
            event.preventDefault();
            var old = document.querySelector('.ca-reply-form');
            if (old) {
                old.remove();
            }
            var form = main.cloneNode(true);
            form.classList.add('ca-reply-form');
            form.reset();
            form.querySelector('[name="parent_id"]').value = link.dataset.parent;
            var name = link.closest('.ca-card').querySelector('.ca-name');
            var heading = document.createElement('p');
            heading.className = 'ca-replying';
            heading.textContent = 'Replying to ' + (name ? name.textContent : 'this comment');
            form.prepend(heading);
            var cancel = document.createElement('button');
            cancel.type = 'button';
            cancel.className = 'ca-cancel';
            cancel.textContent = 'Cancel';
            cancel.addEventListener('click', function () {
                form.remove();
                showFresh(true);
                link.focus();
            });
            form.querySelector('[type="submit"]').after(cancel);
            link.closest('.ca-actions').after(form);
            showFresh(false);
            form.querySelector('[name="name"]').focus();
        }
    });
})();
