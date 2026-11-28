"""Private local PDF text extraction. Does not execute PDF scripts or call a network service."""
import sys
from pypdf import PdfReader

reader = PdfReader(sys.argv[1])
if reader.is_encrypted:
    raise ValueError('Use an unencrypted searchable curriculum PDF.')
if len(reader.pages) > 50:
    raise ValueError('Split curriculum files into documents of at most 50 pages.')
parts = [page.extract_text(extraction_mode='layout') or '' for page in reader.pages]
text = '\n'.join(parts)
if len(text.encode('utf-8')) > 2_000_000:
    raise ValueError('Extracted curriculum text exceeds the import limit.')
sys.stdout.write(text)
