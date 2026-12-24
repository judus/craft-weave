# Staff directory

A directory and a sidebar both show people. The sidebar needs a compact version. Use a Matrix field called `staff` with a nested entry type `person`. Give people a title for the name and a Plain Text field `jobTitle` on the Content tab.

## Ask for the compact variant

In the sidebar, request one compact block per person.

```twig
{% for person in entry.staff %}
    {{ weave.block(person, 'compact') }}
{% endfor %}
```

The stock block renders the public fields. Inspect it before writing a template. You already have `block--person--compact`. If the only change is spacing, you can stop here and target that class.

## Change just the compact markup

To put the name and job title on one line, create `themes/default/twig/blocks/block--person--compact.twig`.

```twig
<p{{ attr(attributes) }}>
    <strong>{{ entry.title|e }}</strong>
    {% if entry.jobTitle %}<span>{{ entry.jobTitle|e }}</span>{% endif %}
</p>
```

The title is a native property, so we print it explicitly. When the job title is empty there’s no empty span. A call to `weave.blocks(entry.staff)` on the directory page still looks for `blocks/block--person.twig` and then `blocks/block.twig`.

[Follow the lookup](../concepts/template-resolution.md) · [Read the naming philosophy](../philosophy.md)

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
