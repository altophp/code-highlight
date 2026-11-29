Example
=======

.. code-block:: php
   :linenos:
   :caption: Greeting

   function greet(string $name): string
   {
       return "Hello, " . $name;
   }

.. code:: yaml

   framework:
       secret: '%env(APP_SECRET)%'

.. code-block:: unknown-language

   Kept as a literal block.

.. code-block::

   No language.

.. raw:: html

   <strong>Raw HTML</strong>

.. math::

   E = mc^2

After the code.
