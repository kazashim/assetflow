#!/bin/bash
# GitHub Pages Deployment Script

# Add changes
git add -A

# Commit changes
git commit -m "Deploy documentation - $(date)"

# Push to gh-pages
git push origin gh-pages
