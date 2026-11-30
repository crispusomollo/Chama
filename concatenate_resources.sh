#!/bin/bash

if [ "$#" -ne 2 ]; then
    echo "Usage: $0 <source_folder> <destination_file>"
    exit 1
fi

SOURCE_DIR=$1
DEST_FILE=$2

# Clear or create the destination file
> "$DEST_FILE"

# Find all files recursively and process them
find "$SOURCE_DIR" -type f | while read -r file; do
    echo "Processing: $file"
    
    # Add a header for clarity
    echo "--- START OF FILE: $file ---" >> "$DEST_FILE"
    
    # Append the actual content
    cat "$file" >> "$DEST_FILE"
    
    # Add a footer and newline for readability
    echo -e "\n--- END OF FILE: $file ---\n" >> "$DEST_FILE"
done

echo "Done! All files (including subfolders) merged into $DEST_FILE"
