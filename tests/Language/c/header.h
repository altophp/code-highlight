#pragma once

#include <stddef.h>

#ifdef __cplusplus
extern "C" {
#endif

/// Opaque handle to a parser instance.
typedef struct parser parser_t;

typedef void (*parser_callback)(parser_t *parser, const char *token, size_t length);

parser_t *parser_create(size_t capacity);
void parser_destroy(parser_t *parser);
int parser_feed(parser_t *parser, const char *input, size_t length, parser_callback callback);

/* Inline helpers stay valid C and C++. */
static inline int parser_is_empty(const parser_t *parser) {
    return parser == NULL;
}

#ifdef __cplusplus
}
#endif
