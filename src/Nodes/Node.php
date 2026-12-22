<?php

namespace Tey\Croissant\Nodes;

/**
 * A piece of a Croissant document. Templates compose nodes instead of emitting HTML; an engine adapter serialises them (with the engine's
 * workarounds, e.g. mPDF's table-wrapped keep-together and cell-level styles). Text is always plain and escaped by the serialiser.
 */
interface Node {}
