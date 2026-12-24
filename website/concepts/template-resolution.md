# Which template wins?

**Weave checks the most specific filename in every source before trying a more general filename.** For a compact person block in a Forest theme that extends Default, read each row from left to right, then move down.

| Inside `blocks/` | Forest | Default | Weave |
| --- | --- | --- | --- |
| `block--person--compact.twig` | 1 | 2 | 3 |
| `block--person.twig` | 4 | 5 | 6 |
| `block.twig` | 7 | 8 | 9 |

Suppose Default provides `block--person.twig` and Forest provides `block.twig`. Number 5 wins. Add `block--person--compact.twig` to Forest to change only that variant. The class remains `block--person--compact` in either case when you keep the supplied attributes.

The first existing file wins. If it returns an empty string, the result is empty. If its Twig fails, you see the error. A missing variant can render a complete default view, so supply a teaser template before using entries as teasers.

## When you already know the file

| Intent | Twig |
| --- | --- |
| Find this exact relative path in theme order | `weave.template('layout/styles')` |
| Continue the current filename in the next sources | `weave.parentTemplate()` |
| Always use a particular source | `{% include '@weave/default/layout/styles.twig' %}` |

A logical path omits `.twig`. A direct `@weave/` reference requires it. These lookups raise an error if they miss. They never broaden to a generic presentation.

[Understand sources](themes.md) · [Inspect the actual search](../guides/debugging.md)

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
