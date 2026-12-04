# Comments plugin design record

The orientation lives in [README.md](../README.md) (what it does, how to configure it). This doc
keeps the why and what bit us.

## The entity hides email, token and the IP hash (decided 2026-11-30)

`Comment::$_hidden = ['email', 'token', 'ip_hash']`. Rows carry the writer's address, the
confirmation token (which alone can confirm or delete their comment) and a keyed IP hash. None of
that may reach templates, JSON or debug output — even by accident. `_hidden` removes the fields
from `toArray()`, `jsonSerialize()` and array access; it does not remove them from `->get()` and
direct property reads.

Cost: code that treats the entity as an array — tests especially — sees no token and no email, and
the failure surfaces somewhere unrelated (a "route not found" in our case, from a URL built with an
empty token). Reading a hidden field is `->get('token')`, or `enableHydration(false)` for the whole
row. `tests/TestCase/CommentFlowTest.php` has `rawRow()`/`rawRows()` where all hidden fields are
visible; tests elsewhere use `->get()`.
