# Makefile for Hugo documentation
#

HUGO ?= hugo
BUILDDIR ?= build

.PHONY: help clean html

help:
	@echo "Please use 'make <target>' where <target> is one of"
	@echo "  html       to build the standalone HTML user guide"
	@echo "  clean      to remove build output"

clean:
	rm -rf $(BUILDDIR)

html:
	$(HUGO) --source . --destination $(CURDIR)/$(BUILDDIR)/html --cleanDestinationDir
	@echo "Build finished. The HTML pages are in $(BUILDDIR)/html."
